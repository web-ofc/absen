<?php

namespace App\Services;

use App\Models\Cuti;
use App\Models\PengajuanCuti;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PengajuanCutiService
{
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
        ?Carbon $now = null
    ): array {
        $now = $now ? $now->copy()->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $currentYear = (int) $now->year;

        $periodeAktif = $this->periodeService->getActivePeriod($now);
        if (!$periodeAktif) {
            throw new InvalidArgumentException('Periode cuti aktif tidak ditemukan.');
        }

        $periodeRollover = $this->periodeService->getRolloverPeriod($now);

        $isHalfDay = (int) $cuti->is_half_day === 1;
        $hariKalender = $this->countCalendarDays($start, $end);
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

                    $records1 = $this->buildAllocationRecords(
                        $karyawanId,
                        $start,
                        $part1End,
                        $cuti,
                        $baseData,
                        $excludeReferensiId,
                        false,
                        $skipEligibilityCheck,
                        $now
                    );

                    $records2 = $this->buildAllocationRecords(
                        $karyawanId,
                        $part2Start,
                        $end,
                        $cuti,
                        $baseData,
                        $excludeReferensiId,
                        false,
                        $skipEligibilityCheck,
                        $now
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
                    $tahunAktif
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
        int $tahunAktif
    ): array {
        $isHalfDay = (int) $cuti->is_half_day === 1;
        $cutiHalfDay = Cuti::where('is_half_day', 1)->where('status_saldo', 1)->first();

        $sisaHariAktif = round($jumlahHariSaldo - $sisaRollover, 2);
        $records = [];

        // Jika pengajuan itu sendiri sudah half day (0.5 per hari kalender)
        if ($isHalfDay) {
            $hariKalenderRollover = (int) round($sisaRollover / 0.5);
            $endDateRec1 = $start->copy()->addDays($hariKalenderRollover - 1)->setTimeFrom($end);
            $startDateRec2 = $endDateRec1->copy()->addDay()->setTimeFrom($start);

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
                $endDateRec1 = $start->copy()->addDays($rolloverFullDays - 1);
                $records[] = array_merge($baseData, [
                    'periodecuti_id' => $periodeRolloverId,
                    'cuti_id' => $cuti->id,
                    'cuti_dipakai' => $this->formatHari((float) $rolloverFullDays) . ' hari dari periode ' . $tahunRollover,
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $endDateRec1->format('Y-m-d'),
                ]);
                $splitDate = $endDateRec1->copy()->addDay();
            } else {
                $splitDate = $start->copy();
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
                $startRec4 = $splitDate->copy()->addDay();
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
        $endDateRec1 = $start->copy()->addDays($hariKalenderRollover - 1);
        $startDateRec2 = $endDateRec1->copy()->addDay();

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
}
