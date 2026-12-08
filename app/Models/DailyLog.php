<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyLog extends Model
{
    use HasFactory;

    
    // Gunakan view sebagai table
    protected $table = 'v_daily_attendance_log';

     // View tidak punya primary key biasa, tapi kita set composite
    protected $primaryKey = 'karyawan_id';

     // Relasi ke Karyawan
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
