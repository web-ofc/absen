<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanCuti extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
      public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function atasan()
    {
        return $this->belongsTo(Karyawan::class, 'atasan_id');
    }
    public function cuti()
    {
        return $this->belongsTo(Cuti::class, 'cuti_id');
    }

     public function createdBy()
    {
        return $this->belongsTo(User::class,'created_by_id');
    }
     public function updatedBy()
    {
        return $this->belongsTo(User::class,'updated_by_id');
    }
    // Di model PengajuanCuti
    public function periodeCuti()
    {
        return $this->belongsTo(PeriodeCuti::class, 'periodecuti_id');
    }
}
