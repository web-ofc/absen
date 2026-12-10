<?php

namespace App\Observers;

use App\Models\IzinPulangCepat;
use App\Models\OutsideZone;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use App\Models\PengajuanWorkFromHome;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Satu sumber notifikasi pengajuan untuk web maupun aplikasi:
 * - pengajuan baru  → atasan (cuti, pulang cepat, luar kantor)
 * - izin sakit baru → HR (user role admin), karena HR yang memutuskan
 * - catatan WFH     → atasan, sebagai info (WFH tidak perlu persetujuan)
 * - disetujui/tolak → karyawan pemohon; sakit yang disetujui → atasan diberi info
 * Notifikasi tersimpan di tabel `notifications` dan dikirim sebagai push FCM.
 */
class SubmissionNotificationObserver
{
    /** Kirim setelah transaksi commit, supaya tidak ada notif untuk data yang batal disimpan. */
    public bool $afterCommit = true;

    private const TYPES = [
        PengajuanCuti::class => ['key' => 'leave', 'label' => 'Cuti'],
        PengajuanSakit::class => ['key' => 'sick', 'label' => 'Sakit'],
        IzinPulangCepat::class => ['key' => 'ipc', 'label' => 'Izin Pulang Cepat'],
        OutsideZone::class => ['key' => 'outside_zone', 'label' => 'Lokasi Luar Kantor'],
        PengajuanWorkFromHome::class => ['key' => 'wfh', 'label' => 'WFH'],
    ];

    /** Cuti satu pengajuan bisa terdiri dari beberapa baris (referensi_id sama): kirim sekali saja. */
    private static array $sent = [];

    public function created(Model $row): void
    {
        $status = $row->getAttribute('status');

        if ($status === null || $status === 'pending') {
            match (true) {
                $row instanceof PengajuanSakit => $this->toHr($row),
                $row instanceof PengajuanWorkFromHome => $this->wfhInfoToSupervisor($row),
                default => $this->toSupervisor($row),
            };
        } elseif ($this->isDecision($status)) {
            $this->toEmployee($row, $status, 'dicatat');
        }
    }

    public function updated(Model $row): void
    {
        if ($row->wasChanged('status')) {
            // Beranda app (flag izin hari ini, saldo cuti) langsung segar, tidak menunggu TTL cache.
            \App\Services\UserContextCacheService::forgetForKaryawan(
                $row->getAttribute('karyawan_id') ? (int) $row->getAttribute('karyawan_id') : null
            );
        }

        if ($row->wasChanged('status') && $this->isDecision($row->status)) {
            $this->toEmployee($row, $row->status, 'diputuskan');
            if ($row instanceof PengajuanSakit && $row->status === 'approved') {
                $this->sickApprovedInfoToSupervisor($row);
            }
        }
    }

    public static function resetSent(): void
    {
        self::$sent = [];
    }

    private function isDecision(?string $status): bool
    {
        return in_array($status, ['approved', 'reject', 'rejected'], true);
    }

    private function toSupervisor(Model $row): void
    {
        $atasanId = $row->getAttribute('atasan_id')
            ?: DB::table('karyawans')->where('id', $row->karyawan_id)->value('atasan_id');
        if (!$atasanId || !$this->once($row, 'submitted')) {
            return;
        }

        $type = self::TYPES[$row::class];
        $this->send(
            User::where('karyawan_id', $atasanId)->first(),
            "Ada pengajuan {$type['label']} baru",
            "{$this->employeeName($row)} mengajukan {$this->subject($row)} {$this->period($row)}. Cek dan putuskan, yuk.",
            "{$type['key']}_submitted",
            $row
        );
    }

    /** Izin sakit diputuskan HR: kirim ke semua user role admin. */
    private function toHr(Model $row): void
    {
        if (!$this->once($row, 'submitted')) {
            return;
        }

        $name = $this->employeeName($row);
        foreach (User::where('role', 'admin')->get() as $hr) {
            $this->send(
                $hr,
                'Ada izin sakit baru',
                "{$name} izin sakit {$this->period($row)}. Cek surat dokternya dan putuskan, ya.",
                'sick_submitted',
                $row
            );
        }
    }

    /** Atasan cukup tahu bahwa izin sakit anggota timnya sudah disetujui HR. */
    private function sickApprovedInfoToSupervisor(Model $row): void
    {
        $atasan = $this->supervisorOf($row);
        if (!$atasan || !$this->once($row, 'approved_info')) {
            return;
        }

        $name = $this->employeeName($row);
        $this->send(
            $atasan,
            "Izin sakit {$name} disetujui HR",
            "{$name} izin sakit {$this->period($row)}. Semoga lekas pulih.",
            'team_sick_approved',
            $row
        );
    }

    /** WFH tidak perlu persetujuan: atasan hanya diberi info. */
    private function wfhInfoToSupervisor(Model $row): void
    {
        $atasan = $this->supervisorOf($row);
        if (!$atasan || !$this->once($row, 'submitted')) {
            return;
        }

        $name = $this->employeeName($row);
        $this->send(
            $atasan,
            "{$name} kerja dari rumah",
            "{$name} mencatat WFH {$this->period($row)}.",
            'team_wfh',
            $row
        );
    }

    private function supervisorOf(Model $row): ?User
    {
        $atasanId = $row->getAttribute('atasan_id')
            ?: DB::table('karyawans')->where('id', $row->karyawan_id)->value('atasan_id');

        return $atasanId ? User::where('karyawan_id', $atasanId)->first() : null;
    }

    private function toEmployee(Model $row, string $status, string $mode): void
    {
        if (!$this->once($row, $status)) {
            return;
        }

        $type = self::TYPES[$row::class];
        $approved = $status === 'approved';
        $word = $approved ? 'disetujui' : 'ditolak';
        $actor = Auth::user()?->name;
        $note = $row->getAttribute('note_approval') ?: $row->getAttribute('catatan_approval');
        $by = $actor ? " oleh {$actor}" : '';

        $body = match (true) {
            $mode === 'dicatat' => "Pengajuan {$this->subject($row)} {$this->period($row)} udah dicatat HR dengan status {$word}.",
            $approved => "Pengajuan {$this->subject($row)} {$this->period($row)} udah disetujui{$by}.",
            default => "Pengajuan {$this->subject($row)} {$this->period($row)} belum bisa disetujui{$by}.",
        };
        if ($note) {
            $body .= " Catatan: {$note}";
        }

        $this->send(
            User::where('karyawan_id', $row->karyawan_id)->first(),
            $approved ? "{$type['label']} kamu disetujui!" : "Pengajuan {$type['label']} belum disetujui",
            $body,
            "{$type['key']}_" . ($approved ? 'approved' : 'rejected'),
            $row
        );
    }

    private function send(?User $target, string $title, string $body, string $category, Model $row): void
    {
        // Orang yang melakukan aksi tidak perlu diberi tahu tentang aksinya sendiri.
        if (!$target || $target->id === Auth::id()) {
            return;
        }

        try {
            $target->notify(new HaadhirAppNotification($title, $body, $category, array_filter([
                'type' => self::TYPES[$row::class]['key'],
                'id' => $row->getKey(),
                'referensi_id' => $row->getAttribute('referensi_id'),
                'status' => $row->getAttribute('status'),
            ], fn ($v) => $v !== null)));
        } catch (\Throwable $e) {
            Log::warning('Submission notification failed', ['category' => $category, 'error' => $e->getMessage()]);
        }
    }

    private function once(Model $row, string $event): bool
    {
        // Baris pertama bundle cuti belum punya referensi_id saat dibuat; referensinya = id baris itu sendiri.
        $ref = $row->getAttribute('referensi_id') ?: $row->getKey();
        $key = $row::class . ":{$ref}:{$event}";
        if (isset(self::$sent[$key])) {
            return false;
        }
        self::$sent[$key] = true;

        return true;
    }

    private function employeeName(Model $row): string
    {
        return (string) (DB::table('karyawans')->where('id', $row->karyawan_id)->value('nama_lengkap') ?? 'Karyawan');
    }

    private function subject(Model $row): string
    {
        if ($row instanceof PengajuanCuti && $row->cuti_id) {
            return (string) (DB::table('cutis')->where('id', $row->cuti_id)->value('kategori_cuti') ?? 'cuti');
        }

        return strtolower(self::TYPES[$row::class]['label']) === 'wfh' ? 'WFH' : strtolower(self::TYPES[$row::class]['label']);
    }

    private function period(Model $row): string
    {
        $fmt = fn ($d) => $d ? Carbon::parse($d)->translatedFormat('d M Y') : '-';

        if ($row instanceof PengajuanCuti && $row->referensi_id) {
            $range = PengajuanCuti::where('referensi_id', $row->referensi_id)
                ->selectRaw('MIN(start_date) s, MAX(end_date) e')->first();
            $start = $range->s ?? $row->start_date;
            $end = $range->e ?? $row->end_date;
        } else {
            $start = $row->getAttribute('start_date') ?? $row->getAttribute('date');
            $end = $row->getAttribute('end_date') ?? $start;
        }

        return $start == $end ? "tanggal {$fmt($start)}" : "{$fmt($start)} s.d. {$fmt($end)}";
    }
}
