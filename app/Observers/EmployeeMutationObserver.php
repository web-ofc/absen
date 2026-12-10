<?php

namespace App\Observers;

use App\Models\MutasiJabatan;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Mutasi jabatan / perusahaan yang dicatat HR di web → notifikasi (in-app + push) ke karyawan.
 * Hanya saat data mutasi baru dibuat; koreksi data lama tidak dikirim ulang.
 */
class EmployeeMutationObserver
{
    /** Kirim setelah transaksi commit, supaya tidak ada notif untuk data yang batal disimpan. */
    public bool $afterCommit = true;

    public function created(Model $row): void
    {
        $user = User::where('karyawan_id', $row->getAttribute('karyawan_id'))->first();
        if (!$user) {
            return;
        }

        $date = $row->getAttribute('tgl_mutasi')
            ? Carbon::parse($row->getAttribute('tgl_mutasi'))->locale('id')->translatedFormat('j F Y')
            : null;
        $since = $date ? "Mulai {$date}, " : '';

        if ($row instanceof MutasiJabatan) {
            $name = DB::table('jabatans')->where('id', $row->getAttribute('jabatan_baru_id'))->value('nama_jabatan');
            if (!$name) {
                return;
            }
            [$title, $body] = [
                'Ada kabar soal jabatanmu',
                "{$since}jabatanmu menjadi {$name}. Selamat menjalani peran baru!",
            ];
        } else {
            $name = DB::table('companies')->where('id', $row->getAttribute('company_baru_id'))->value('company_name');
            if (!$name) {
                return;
            }
            [$title, $body] = [
                'Ada kabar soal penempatanmu',
                "{$since}kamu bergabung di {$name}. Semoga lancar di tempat baru!",
            ];
        }

        try {
            $user->notify(new HaadhirAppNotification($title, $body, 'employee_mutation', [
                'type' => $row instanceof MutasiJabatan ? 'job' : 'company',
                'id' => $row->getKey(),
            ]));
        } catch (\Throwable $e) {
            Log::warning('Mutation notification failed', ['error' => $e->getMessage()]);
        }
    }
}
