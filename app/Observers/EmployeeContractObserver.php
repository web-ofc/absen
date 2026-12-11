<?php

namespace App\Observers;

use App\Models\KontrakKaryawan;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Kontrak karyawan yang dibuat / diperbarui HR di web → notifikasi (in-app + push) ke karyawan,
 * sama seperti mutasi. Update hanya dikirim bila tanggal atau jenis kontrak berubah
 * (ganti file / nomor saja tidak dikirim).
 */
class EmployeeContractObserver
{
    /** Kirim setelah transaksi commit, supaya tidak ada notif untuk data yang batal disimpan. */
    public bool $afterCommit = true;

    private const WATCHED = ['start_date_kontrak', 'end_date_kontrak', 'jenis_kontrak_id'];

    public function created(KontrakKaryawan $row): void
    {
        $this->send($row, 'Kontrak kerjamu sudah dicatat');
    }

    public function updated(KontrakKaryawan $row): void
    {
        if (!$row->wasChanged(self::WATCHED)) {
            return;
        }
        $this->send($row, 'Kontrak kerjamu diperbarui');
    }

    private function send(KontrakKaryawan $row, string $title): void
    {
        $user = User::where('karyawan_id', $row->karyawan_id)->first();
        if (!$user) {
            return;
        }

        $fmt = fn ($d) => $d ? Carbon::parse($d)->locale('id')->translatedFormat('j F Y') : null;
        $start = $fmt($row->start_date_kontrak);
        $end = $fmt($row->end_date_kontrak);
        $type = DB::table('jenis_kontraks')->where('id', $row->jenis_kontrak_id)->value('nama_kontrak');
        $type = $type ? trim((string) $type) : 'Kontrak';

        $period = match (true) {
            $start && $end => "berlaku {$start} sampai {$end}",
            (bool) $start => "berlaku mulai {$start}",
            (bool) $end => "berlaku sampai {$end}",
            default => null,
        };
        $body = $period ? "{$type}, {$period}." : "{$type}.";
        $body .= ' Hubungi HR kalau ada yang perlu ditanyakan.';

        try {
            $user->notify(new HaadhirAppNotification($title, $body, 'employee_contract', [
                'type' => 'contract',
                'id' => $row->getKey(),
            ]));
        } catch (\Throwable $e) {
            Log::warning('Contract notification failed', ['error' => $e->getMessage()]);
        }
    }
}
