<?php

namespace App\Services;

use App\Models\Cuti;
use App\Models\PengajuanCuti;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PengajuanCutiService
{
    /**
     * Cuti 90 hari kalender (libur tidak dipotong, tanggal selesai otomatis):
     * 1 = melahirkan, 19 = keguguran karyawan.
     */
    public const CALENDAR_DAY_LEAVE_IDS = [1, 19];

    public function __construct(private readonly PeriodeCutiService $periodeService)
    {
    }

    /**
     * Validasi & pecah (alokasikan) pengajuan cuti yang memotong saldo (status_saldo = 1)
     * menjadi 1 atau beberapa record pengajuan_cutis beserta periodecuti_id dan cuti_dipakai.
     *
     * @param  int          $karyawanId
     * @param  Carbon       $start
     * @param  Carbon       $end
     * @param  Cuti         $cuti
     * @param  array        $baseData                 Data dasar pengajuan (status, alasan_cuti, atasan_id, dll)
     * @param  int|null     $excludeReferensiId       Referensi ID yang di-exclude saat update
     * @param  bool         $allowAutoSplitCrossJuly  True khusus konversi otomatis sakit ditolak HR
     * @param  bool         $skipEligibilityCheck     True khusus konversi otomatis sakit ditolak HR
     * @param  Carbon|null  $now                      Override tanggal saat ini (untuk testing)
     * @return array<int, array<string, mixed>>       Daftar payload siap insert ke PengajuanCuti::create()
     *
     * @throws InvalidArgumentException
     */
    public function buildAllocationRecords(
        int $karyawanId,
        Carbon $start,
        Carbon $end,
        Cuti $cuti,
        array $baseData,
        ?int $excludeReferensiId = null,
        bool $allowAutoSplitCrossJuly = false,
        bool $skipEligibilityCheck = false,
        ?Carbon $now = null,
        ?array $workDates = null
    ): array {
        $records = $this->allocate(
            $karyawanId, $start, $end, $cuti, $baseData,
            $excludeReferensiId, $allowAutoSplitCrossJuly, $skipEligibilityCheck, $now, $workDates
        );

        return $workDates === null ? $records : $this->toWorkBlocks($records, $workDates);
    }

    /**
     * Inti alokasi. Bila $workDates diisi (daftar hari efektif Y-m-d dari WorkdayService),
     * jumlah hari & titik potong rollover dihitung per hari efektif, bukan hari kalender.
     */
    private function allocate(
        int $karyawanId,
        Carbon $start,
        Carbon $end,
        Cuti $cuti,
        array $baseData,
        ?int $excludeReferensiId,
        bool $allowAutoSplitCrossJuly,
        bool $skipEligibilityCheck,
        ?Carbon $now,
        ?array $workDates
    ): array {
        $now = $now ? $now->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $currentYear = (int) $now->year;

        $periodeAktif = $this->periodeService->getActivePeriod($now);
        if (!$periodeAktif) {
            throw new InvalidArgumentException('Periode cuti aktif tidak ditemukan.');
        }

        $periodeRollover = $this->periodeService->getRolloverPeriod($now);

        $isHalfDay = (int) $cuti->is_half_day === 1;
        $hariKalender = $workDates !== null
            ? count($this->datesWithin($workDates, $start, $end))
            : $this->countCalendarDays($start, $end);
        $jumlahHariSaldo = $isHalfDay ? ($hariKalender * 0.5) : (float) $hariKalender;

        // ================================================================
        // 1. CEK LINTAS BATAS 1 JULI (saat periode rollover masih aktif)
        // ================================================================
        if ($periodeRollover && $periodeRollover->expired_cuti_end) {
            $rolloverEndStr = Carbon::parse($periodeRollover->expired_cuti_end)->format('Y-m-d');
            $startStr = $start->format('Y-m-d');
            $endStr = $end->format('Y-m-d');

            if ($startStr <= $rolloverEndStr && $endStr > $rolloverEndStr) {
                if ($allowAutoSplitCrossJuly) {
                    // Khusus konversi sakit ditolak HR: split otomatis pada batas 30 Juni & 1 Juli
                    $part1End = Carbon::parse($rolloverEndStr)->setTimeFrom($end);
                    $part2Start = Carbon::parse($rolloverEndStr)->addDay()->setTimeFrom($start);

                    $records1 = $this->allocate(
                        $karyawanId,
                        $start,
                        $part1End,
                        $cuti,
                        $baseData,
                        $excludeReferensiId,
                        false,
                        $skipEligibilityCheck,
                        $now,
                        $workDates === null ? null : $this->datesWithin($workDates, $start, $part1End)
                    );

                    $records2 = $this->allocate(
                        $karyawanId,
                        $part2Start,
                        $end,
                        $cuti,
                        $baseData,
                        $excludeReferensiId,
                        false,
                        $skipEligibilityCheck,
                        $now,
                        $workDates === null ? null : $this->datesWithin($workDates, $part2Start, $end)
                    );

                    return array_merge($records1, $records2);
                }

                $rolloverEndLabel = Carbon::parse($rolloverEndStr)->translatedFormat('j F Y');
                $nextDayLabel = Carbon::parse($rolloverEndStr)->addDay()->translatedFormat('j F Y');

                throw new InvalidArgumentException(
                    "Pengajuan cuti tidak boleh melewati batas periode rollover ({$rolloverEndLabel}). " .
                    "Silakan pisahkan menjadi 2 pengajuan (s/d {$rolloverEndLabel} dan mulai {$nextDayLabel})."
                );
            }
        }

        // ================================================================
        // 2. CEK PENGAJUAN UNTUK TANGGAL DI TAHUN DEPAN (mis. Des 2026 ajukan Jan 2027)
        //    Aturan: Boleh HANYA jika masih punya saldo positif periode aktif (rollover),
        //    dan TIDAK boleh mengambil/akumulasi jatah periode tahun depan.
        // ================================================================
        if ((int) $end->year > $currentYear) {
            $aktifEndStr = $periodeAktif->expired_cuti_end
                ? Carbon::parse($periodeAktif->expired_cuti_end)->format('Y-m-d')
                : ($currentYear + 1) . '-06-30';

            if ($end->format('Y-m-d') > $aktifEndStr) {
                $aktifEndLabel = Carbon::parse($aktifEndStr)->translatedFormat('j F Y');
                throw new InvalidArgumentException(
                    "Tanggal selesai cuti melewati batas periode {$periodeAktif->periode_tahun} ({$aktifEndLabel}). " .
                    "Pengajuan untuk periode tahun depan baru dapat dilakukan setelah periode dimulai."
                );
            }

            $saldoAktif = DB::table('saldo_cutis_view')
                ->where('karyawan_id', $karyawanId)
                ->where('periode_cuti_id', $periodeAktif->id)
                ->first();

            $sisaAktifAsli = $saldoAktif ? (float) $saldoAktif->sisa_cuti : 0.0;
            $pendingAktif = $this->getPendingDaysOnPeriod($karyawanId, $periodeAktif->id, $excludeReferensiId);
            $sisaAktifEfektif = $sisaAktifAsli - $pendingAktif;

            if (!$skipEligibilityCheck && $sisaAktifEfektif < $jumlahHariSaldo) {
                $tersediaStr = $this->formatHari(max(0.0, $sisaAktifEfektif));
                $butuhStr = $this->formatHari($jumlahHariSaldo);
                $nextYear = (int) $end->year;

                throw new InvalidArgumentException(
                    "Tidak dapat mengajukan cuti untuk tahun {$nextYear} karena sisa cuti periode {$currentYear} " .
                    "tidak mencukupi (tersedia {$tersediaStr} hari, dibutuhkan {$butuhStr} hari). " .
                    "Pengajuan tidak dapat menggunakan jatah periode {$nextYear} sebelum 1 Januari {$nextYear}."
                );
            }

            // Sisa periode aktif cukup -> potong 100% dari periode aktif (TIDAK sentuh periode tahun depan)
            $tahunAktif = $this->periodeService->extractStartYear($periodeAktif);

            return [
                array_merge($baseData, [
                    'periodecuti_id' => $periodeAktif->id,
                    'cuti_id' => $cuti->id,
                    'cuti_dipakai' => $this->formatHari($jumlahHariSaldo) . ' hari dari periode ' . $tahunAktif,
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                ]),
            ];
        }

        // ================================================================
        // 3. CEK BACKDATE TAHUN LALU (khusus admin menginput data tahun sebelumnya)
        // ================================================================
        if ((int) $start->year < $currentYear && (int) $end->year < $currentYear) {
            $periodeBackdate = $this->periodeService->getPeriodByYear((int) $start->year) ?? $periodeAktif;
            $tahunBackdate = $this->periodeService->extractStartYear($periodeBackdate);

            return [
                array_merge($baseData, [
                    'periodecuti_id' => $periodeBackdate->id,
                    'cuti_id' => $cuti->id,
                    'cuti_dipakai' => $this->formatHari($jumlahHariSaldo) . ' hari dari periode ' . $tahunBackdate,
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                ]),
            ];
        }

        // ================================================================
        // 4. CEK ELIGIBILITY SALDO PERIODE AKTIF
        // ================================================================
        $saldoAktif = DB::table('saldo_cutis_view')
            ->where('karyawan_id', $karyawanId)
            ->where('periode_cuti_id', $periodeAktif->id)
            ->first();

        if (!$saldoAktif && !$skipEligibilityCheck) {
            throw new InvalidArgumentException(
                'Saldo cuti karyawan tidak ditemukan untuk periode ini. Pastikan karyawan berstatus aktif, kontrak PKWT/PKWTT, dan Start Date Cuti sudah diisi.'
            );
        }

        $tahunAktif = $this->periodeService->extractStartYear($periodeAktif);

        // ================================================================
        // 5. CEK PENGGUNAAN ROLLOVER (HANYA jika tanggal cuti <= 30 Juni)
        // ================================================================
        $bolehPakaiRollover = false;
        if ($periodeRollover && $periodeRollover->expired_cuti_end) {
            $rolloverEndStr = Carbon::parse($periodeRollover->expired_cuti_end)->format('Y-m-d');
            if ($end->format('Y-m-d') <= $rolloverEndStr) {
                $bolehPakaiRollover = true;
            }
        }

        if ($bolehPakaiRollover && $periodeRollover) {
            $saldoRollover = DB::table('saldo_cutis_view')
                ->where('karyawan_id', $karyawanId)
                ->where('periode_cuti_id', $periodeRollover->id)
                ->first();

            $sisaRolloverAsli = $saldoRollover ? max(0.0, (float) $saldoRollover->sisa_cuti) : 0.0;
            $pendingRollover = $this->getPendingDaysOnPeriod($karyawanId, $periodeRollover->id, $excludeReferensiId);
            $sisaRolloverEfektif = max(0.0, $sisaRolloverAsli - $pendingRollover);
            $tahunRollover = $this->periodeService->extractStartYear($periodeRollover);

            // Guard pending rollover jika butuh split tapi masih ada pending memakai rollover
            if (!$skipEligibilityCheck && $pendingRollover > 0 && $jumlahHariSaldo > $sisaRolloverEfektif) {
                $pendingDetails = PengajuanCuti::where('karyawan_id', $karyawanId)
                    ->where('status', 'pending')
                    ->where('periodecuti_id', $periodeRollover->id)
                    ->when($excludeReferensiId, fn ($q) => $q->where('referensi_id', '!=', $excludeReferensiId))
                    ->orderBy('start_date', 'asc')
                    ->get();

                $listPending = $pendingDetails->map(function ($item) {
                    return Carbon::parse($item->start_date)->translatedFormat('j F Y')
                        . ' s/d '
                        . Carbon::parse($item->end_date)->translatedFormat('j F Y');
                })->join('; ');

                throw new InvalidArgumentException(
                    "Tidak dapat membuat pengajuan ini. Masih ada pengajuan pending yang menggunakan sisa cuti tahun {$tahunRollover} " .
                    "(total " . $this->formatHari($pendingRollover) . " hari dipesan): {$listPending}. " .
                    "Sisa rollover efektif: " . $this->formatHari($sisaRolloverEfektif) . " hari, sedangkan pengajuan baru butuh " .
                    $this->formatHari($jumlahHariSaldo) . " hari. Mohon tunggu pengajuan tersebut disetujui atau batalkan terlebih dahulu."
                );
            }

            if ($sisaRolloverEfektif > 0) {
                // CASE 5A: Rollover cukup -> 1 record pakai periode rollover
                if ($jumlahHariSaldo <= $sisaRolloverEfektif) {
                    return [
                        array_merge($baseData, [
                            'periodecuti_id' => $periodeRollover->id,
                            'cuti_id' => $cuti->id,
                            'cuti_dipakai' => $this->formatHari($jumlahHariSaldo) . ' hari dari periode ' . $tahunRollover,
                            'start_date' => $start->format('Y-m-d H:i:s'),
                            'end_date' => $end->format('Y-m-d H:i:s'),
                        ]),
                    ];
                }

                // CASE 5B: Rollover ada tapi tidak cukup -> AUTO-SPLIT (rollover + periode aktif)
                return $this->splitRolloverAndActive(
                    $start,
                    $end,
                    $cuti,
                    $baseData,
                    $sisaRolloverEfektif,
                    $jumlahHariSaldo,
                    $periodeRollover->id,
                    $tahunRollover,
                    $periodeAktif->id,
                    $tahunAktif,
                    $workDates === null ? null : $this->datesWithin($workDates, $start, $end)
                );
            }
        }

        // ================================================================
        // 6. DEFAULT: PAKAI PERIODE AKTIF (boleh minus, tanpa batas)
        // ================================================================
        return [
            array_merge($baseData, [
                'periodecuti_id' => $periodeAktif->id,
                'cuti_id' => $cuti->id,
                'cuti_dipakai' => $this->formatHari($jumlahHariSaldo) . ' hari dari periode ' . $tahunAktif,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
            ]),
        ];
    }

    /**
     * Rencana hari efektif: null bila jenis cuti dihitung per hari kalender.
     */
    public function workPlan(int $karyawanId, ?Cuti $cuti, Carbon $start, Carbon $end): ?array
    {
        if (!$cuti || in_array((int) $cuti->id, self::CALENDAR_DAY_LEAVE_IDS, true)) {
            return null;
        }

        return app(WorkdayService::class)->planFor($karyawanId, $start, $end);
    }

    /**
     * Validasi rentang terhadap hari efektif. Mengembalikan pesan galat atau null.
     */
    public function workPlanError(?array $plan, ?Cuti $cuti, bool $isAdmin, string $start, string $end): ?string
    {
        if ($cuti && (int) $cuti->is_half_day === 1 && !$isAdmin && $start !== $end) {
            return 'Cuti setengah hari hanya bisa diajukan untuk 1 tanggal.';
        }
        if ($plan !== null && count($plan['dates']) === 0) {
            return 'Tanggal yang dipilih semuanya hari libur atau tanggal merah. Pilih minimal satu hari kerja.';
        }
        if ($plan !== null && $cuti && !$isAdmin && (int) $cuti->max_hari > 0 && count($plan['dates']) > (int) $cuti->max_hari) {
            return sprintf('%s maksimal %d hari kerja per pengajuan. Kamu memilih %d hari kerja.', $cuti->kategori_cuti, (int) $cuti->max_hari, count($plan['dates']));
        }

        return null;
    }

    public function workPlanNote(?array $plan): string
    {
        if ($plan === null) {
            return '';
        }
        $note = ' ' . count($plan['dates']) . ' hari kerja';
        if ($plan['skipped']) {
            $note .= ', ' . count($plan['skipped']) . ' hari libur/tanggal merah tidak dihitung';
        }

        return $note . '.';
    }

    /**
     * Pengajuan yang tidak memotong saldo, dipecah per blok hari efektif.
     */
    public function nonSaldoRecords(array $data, ?array $plan): array
    {
        $data['cuti_dipakai'] = null;
        $data['periodecuti_id'] = null;

        if ($plan === null) {
            return [$data];
        }

        return array_map(
            fn ($block) => array_merge($data, ['start_date' => $block[0], 'end_date' => $block[1]]),
            $plan['blocks']
        );
    }

    /**
     * Simpan sekumpulan record alokasi menjadi satu bundle dengan referensi_id yang sama.
     *
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, PengajuanCuti>
     */
    public function createBundle(array $records): array
    {
        // Satu transaksi: notifikasi (afterCommit) baru dikirim setelah semua baris punya referensi_id.
        return \Illuminate\Support\Facades\DB::transaction(function () use ($records) {
            $created = [];
            $referensiId = null;

            foreach ($records as $index => $recordData) {
                if ($referensiId !== null) {
                    $recordData['referensi_id'] = $referensiId;
                }
                $pengajuan = PengajuanCuti::create($recordData);

                if ($index === 0) {
                    $referensiId = $pengajuan->id;
                }

                $pengajuan->update(['referensi_id' => $referensiId]);
                $created[] = $pengajuan;
            }

            return $created;
        });
    }

    /**
     * Cari pengajuan cuti/sakit (pending atau disetujui) yang tanggalnya bertabrakan.
     * Mengembalikan pesan galat, atau null bila aman.
     */
    public function findOverlap(int $karyawanId, string $start, string $end, ?int $excludeCutiId = null, ?int $excludeSakitId = null): ?string
    {
        $cuti = PengajuanCuti::with('cuti:id,kategori_cuti')
            ->where('karyawan_id', $karyawanId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->when($excludeCutiId, fn ($q) => $q->where('id', '!=', $excludeCutiId))
            ->orderBy('start_date')
            ->first();
        if ($cuti) {
            $label = $cuti->status === 'approved' ? 'disetujui' : 'menunggu persetujuan';

            return sprintf(
                'Tanggal bertabrakan dengan pengajuan %s (%s s.d. %s) yang %s.',
                $cuti->cuti->kategori_cuti ?? 'cuti',
                Carbon::parse($cuti->start_date)->format('d/m/Y'),
                Carbon::parse($cuti->end_date)->format('d/m/Y'),
                $label
            );
        }

        $sakit = \App\Models\PengajuanSakit::where('karyawan_id', $karyawanId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->when($excludeSakitId, fn ($q) => $q->where('id', '!=', $excludeSakitId))
            ->orderBy('start_date')
            ->first();
        if ($sakit) {
            return sprintf(
                'Tanggal bertabrakan dengan pengajuan sakit (%s s.d. %s).',
                Carbon::parse($sakit->start_date)->format('d/m/Y'),
                Carbon::parse($sakit->end_date)->format('d/m/Y')
            );
        }

        return null;
    }

    /**
     * Hitung total hari saldo yang masih berstatus pending pada periode tertentu.
     */
    public function getPendingDaysOnPeriod(int $karyawanId, int $periodeCutiId, ?int $excludeReferensiId = null): float
    {
        $items = PengajuanCuti::with('cuti:id,is_half_day,status_saldo')
            ->where('karyawan_id', $karyawanId)
            ->where('status', 'pending')
            ->where('periodecuti_id', $periodeCutiId)
            ->when($excludeReferensiId, fn ($q) => $q->where('referensi_id', '!=', $excludeReferensiId))
            ->get();

        return (float) $items->sum(function ($item) {
            if (!$item->cuti || (int) $item->cuti->status_saldo !== 1) {
                return 0.0;
            }
            $days = $this->countCalendarDays(Carbon::parse($item->start_date), Carbon::parse($item->end_date));
            return (int) $item->cuti->is_half_day === 1 ? ($days * 0.5) : (float) $days;
        });
    }

    /**
     * Hitung hari kalender konsisten dengan MySQL DATEDIFF(end_date, start_date) + 1.
     */
    public function countCalendarDays(Carbon $start, Carbon $end): int
    {
        return $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
    }

    public function formatHari(float $val): string
    {
        return rtrim(rtrim(number_format($val, 1, '.', ''), '0'), '.');
    }

    /**
     * Split otomatis antara sisa rollover dan periode aktif (mendukung desimal 0.5).
     */
    private function splitRolloverAndActive(
        Carbon $start,
        Carbon $end,
        Cuti $cuti,
        array $baseData,
        float $sisaRollover,
        float $jumlahHariSaldo,
        int $periodeRolloverId,
        int $tahunRollover,
        int $periodeAktifId,
        int $tahunAktif,
        ?array $workDates = null
    ): array {
        $isHalfDay = (int) $cuti->is_half_day === 1;
        $cutiHalfDay = Cuti::where('is_half_day', 1)->where('status_saldo', 1)->first();

        $sisaHariAktif = round($jumlahHariSaldo - $sisaRollover, 2);
        $records = [];

        // Jika pengajuan itu sendiri sudah half day (0.5 per hari kalender)
        if ($isHalfDay) {
            $hariKalenderRollover = (int) round($sisaRollover / 0.5);
            $endDateRec1 = $this->nthDay($start, $hariKalenderRollover, $workDates)->setTimeFrom($end);
            $startDateRec2 = $this->nextDay($endDateRec1, $workDates)->setTimeFrom($start);

            $records[] = array_merge($baseData, [
                'periodecuti_id' => $periodeRolloverId,
                'cuti_id' => $cuti->id,
                'cuti_dipakai' => $this->formatHari($sisaRollover) . ' hari dari periode ' . $tahunRollover,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $endDateRec1->format('Y-m-d'),
            ]);

            $records[] = array_merge($baseData, [
                'periodecuti_id' => $periodeAktifId,
                'cuti_id' => $cuti->id,
                'cuti_dipakai' => $this->formatHari($sisaHariAktif) . ' hari dari periode ' . $tahunAktif,
                'start_date' => $startDateRec2->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
            ]);

            return $records;
        }

        $rolloverHasDecimal = abs(fmod($sisaRollover, 1.0)) > 0.001;

        if ($rolloverHasDecimal && $cutiHalfDay) {
            $rolloverFullDays = (int) floor($sisaRollover);
            $rolloverHalfDay = round($sisaRollover - $rolloverFullDays, 2);

            if ($rolloverFullDays > 0) {
                $endDateRec1 = $this->nthDay($start, $rolloverFullDays, $workDates);
                $records[] = array_merge($baseData, [
                    'periodecuti_id' => $periodeRolloverId,
                    'cuti_id' => $cuti->id,
                    'cuti_dipakai' => $this->formatHari((float) $rolloverFullDays) . ' hari dari periode ' . $tahunRollover,
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $endDateRec1->format('Y-m-d'),
                ]);
                $splitDate = $this->nextDay($endDateRec1, $workDates);
            } else {
                $splitDate = $this->nthDay($start, 1, $workDates);
            }

            // Half day dari rollover
            $records[] = array_merge($baseData, [
                'periodecuti_id' => $periodeRolloverId,
                'cuti_id' => $cutiHalfDay->id,
                'cuti_dipakai' => $this->formatHari($rolloverHalfDay) . ' hari dari periode ' . $tahunRollover,
                'start_date' => $splitDate->format('Y-m-d'),
                'end_date' => $splitDate->format('Y-m-d'),
            ]);

            // Half day pelengkap di tanggal yang sama dari periode aktif
            $records[] = array_merge($baseData, [
                'periodecuti_id' => $periodeAktifId,
                'cuti_id' => $cutiHalfDay->id,
                'cuti_dipakai' => $this->formatHari($rolloverHalfDay) . ' hari dari periode ' . $tahunAktif,
                'start_date' => $splitDate->format('Y-m-d'),
                'end_date' => $splitDate->format('Y-m-d'),
            ]);

            $sisaSetelahSplit = round($sisaHariAktif - $rolloverHalfDay, 2);
            if ($sisaSetelahSplit > 0) {
                $startRec4 = $this->nextDay($splitDate, $workDates);
                $cutiIdSisa = (abs(fmod($sisaSetelahSplit, 1.0)) > 0.001) ? $cutiHalfDay->id : $cuti->id;

                $records[] = array_merge($baseData, [
                    'periodecuti_id' => $periodeAktifId,
                    'cuti_id' => $cutiIdSisa,
                    'cuti_dipakai' => $this->formatHari($sisaSetelahSplit) . ' hari dari periode ' . $tahunAktif,
                    'start_date' => $startRec4->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                ]);
            }

            return $records;
        }

        // Rollover bilangan bulat (full day)
        $hariKalenderRollover = (int) floor($sisaRollover);
        $endDateRec1 = $this->nthDay($start, $hariKalenderRollover, $workDates);
        $startDateRec2 = $this->nextDay($endDateRec1, $workDates);

        $records[] = array_merge($baseData, [
            'periodecuti_id' => $periodeRolloverId,
            'cuti_id' => $cuti->id,
            'cuti_dipakai' => $this->formatHari((float) $hariKalenderRollover) . ' hari dari periode ' . $tahunRollover,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $endDateRec1->format('Y-m-d'),
        ]);

        $sisaHasDecimal = abs(fmod($sisaHariAktif, 1.0)) > 0.001;
        $cutiIdSisa = ($sisaHasDecimal && $cutiHalfDay) ? $cutiHalfDay->id : $cuti->id;

        $records[] = array_merge($baseData, [
            'periodecuti_id' => $periodeAktifId,
            'cuti_id' => $cutiIdSisa,
            'cuti_dipakai' => $this->formatHari($sisaHariAktif) . ' hari dari periode ' . $tahunAktif,
            'start_date' => $startDateRec2->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);

        return $records;
    }

    /**
     * Hari ke-n (mulai 1) sejak $start: hari kalender, atau hari efektif ke-n bila $workDates diisi.
     */
    private function nthDay(Carbon $start, int $n, ?array $workDates): Carbon
    {
        if ($workDates === null) {
            return $start->copy()->addDays($n - 1);
        }
        $dates = $this->datesWithin($workDates, $start, null);
        $pick = $dates[max(0, min($n, count($dates)) - 1)] ?? $start->format('Y-m-d');

        return Carbon::parse($pick)->setTimeFrom($start);
    }

    /**
     * Hari berikutnya setelah $date: besoknya, atau hari efektif berikutnya bila $workDates diisi.
     */
    private function nextDay(Carbon $date, ?array $workDates): Carbon
    {
        if ($workDates === null) {
            return $date->copy()->addDay();
        }
        $key = $date->format('Y-m-d');
        foreach ($workDates as $d) {
            if ($d > $key) {
                return Carbon::parse($d)->setTimeFrom($date);
            }
        }

        return $date->copy()->addDay();
    }

    /**
     * Ambil tanggal dari $dates yang berada di antara $from dan $to (inklusif, $to null = tanpa batas).
     *
     * @return list<string>
     */
    private function datesWithin(array $dates, Carbon $from, ?Carbon $to): array
    {
        $a = $from->format('Y-m-d');
        $b = $to?->format('Y-m-d');

        return array_values(array_filter($dates, fn ($d) => $d >= $a && ($b === null || $d <= $b)));
    }

    /**
     * Pecah setiap record alokasi menjadi blok hari efektif berurutan (hari libur & tanggal merah
     * tidak disimpan). Semua blok tetap satu bundle (referensi_id sama saat createBundle).
     * Teks cuti_dipakai dihitung ulang per blok sesuai proporsinya.
     *
     * @param  list<string>  $workDates
     */
    private function toWorkBlocks(array $records, array $workDates): array
    {
        $out = [];

        foreach ($records as $record) {
            $from = Carbon::parse(substr((string) $record['start_date'], 0, 10));
            $to = Carbon::parse(substr((string) $record['end_date'], 0, 10));
            $dates = $this->datesWithin($workDates, $from, $to);
            if (!$dates) {
                continue;
            }

            $perDay = null;
            $suffix = null;
            if (!empty($record['cuti_dipakai'])
                && preg_match('/^([\d.]+) hari( dari periode .+)$/', (string) $record['cuti_dipakai'], $m)) {
                $perDay = (float) $m[1] / count($dates);
                $suffix = $m[2];
            }

            foreach (WorkdayService::blocks($dates) as [$blockStart, $blockEnd]) {
                $row = $record;
                $row['start_date'] = $blockStart;
                $row['end_date'] = $blockEnd;
                if ($perDay !== null) {
                    $days = $this->countCalendarDays(Carbon::parse($blockStart), Carbon::parse($blockEnd));
                    $row['cuti_dipakai'] = $this->formatHari($days * $perDay) . ' hari' . $suffix;
                }
                $out[] = $row;
            }
        }

        return $out;
    }
}
