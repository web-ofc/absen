<?php

namespace App\Models;

use App\Services\WorkdayService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanSakit extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // Hari kerja dicatat saat diajukan / tanggalnya diubah, jadi riwayat tidak ikut berubah
        // bila hari kerja karyawan atau tanggal merah diganti belakangan. Berlaku untuk web & app.
        static::saving(function (self $row) {
            if ($row->karyawan_id && $row->isDirty(['start_date', 'end_date', 'karyawan_id'])) {
                $plan = app(WorkdayService::class)->planFor(
                    (int) $row->karyawan_id,
                    Carbon::parse($row->start_date),
                    Carbon::parse($row->end_date)
                );
                $row->tanggal_efektif = $plan['dates'] ? implode(',', $plan['dates']) : null;
            }
        });
    }

    /**
     * Tanggal sakit yang dihitung, bisa dibatasi ke rentang tertentu (mis. satu bulan).
     *
     * @return list<string>
     */
    public function countedDates($from = null, $to = null): array
    {
        return self::datesOf($this->tanggal_efektif, $this->start_date, $this->end_date, $from, $to);
    }

    /**
     * Versi untuk baris query builder. $efektif kosong (data lama) = semua hari kalender.
     *
     * @return list<string>
     */
    public static function datesOf(?string $efektif, $start, $end, $from = null, $to = null): array
    {
        if ($efektif) {
            $dates = explode(',', $efektif);
        } else {
            $dates = [];
            $last = Carbon::parse($end)->startOfDay();
            for ($d = Carbon::parse($start)->startOfDay(); $d->lte($last); $d->addDay()) {
                $dates[] = $d->format('Y-m-d');
            }
        }
        $from = $from ? Carbon::parse($from)->format('Y-m-d') : null;
        $to = $to ? Carbon::parse($to)->format('Y-m-d') : null;

        return array_values(array_filter($dates, fn ($d) => (!$from || $d >= $from) && (!$to || $d <= $to)));
    }

    /** Total hari sakit disetujui seorang karyawan dalam rentang tanggal. */
    public static function approvedDays(int $karyawanId, $from, $to): int
    {
        return self::where('karyawan_id', $karyawanId)
            ->where('status', 'approved')
            ->where('start_date', '<=', Carbon::parse($to)->format('Y-m-d'))
            ->where('end_date', '>=', Carbon::parse($from)->format('Y-m-d'))
            ->get(['id', 'start_date', 'end_date', 'tanggal_efektif'])
            ->sum(fn ($r) => count($r->countedDates($from, $to)));
    }

     public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function atasan()
    {
        return $this->belongsTo(Karyawan::class, 'atasan_id');
    }

     public function createdBy()
    {
        return $this->belongsTo(User::class,'created_by_id');
    }
     public function updatedBy()
    {
        return $this->belongsTo(User::class,'updated_by_id');
    }
}
