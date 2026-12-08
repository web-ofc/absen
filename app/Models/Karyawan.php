<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
     public function user()
    {
        return $this->belongsTo(User::class);
    }
     public function atasan()
    {
        return $this->belongsTo(Karyawan::class,'atasan_id');
    }

    public function bawahan()
    {
        return $this->hasMany(Karyawan::class, 'atasan_id');
    }
        public function getIsAtasanAttribute()
    {
        return $this->bawahan()->exists();
    }

    
    public function dataKeluarga()
    {
       return $this->hasMany(DataKeluarga::class); 
    }

    public function susunanKeluarga()
    {
        return $this->hasMany(SusunanKeluarga::class); 
    }

    public function riwayatPendidikan()
    {
         return $this->hasMany(RiwayatPendidikan::class); 
    }

    public function pengalamanKerja()
    {
         return $this->hasMany(PengalamanKerja::class); 
    }
    public function emergencyInformation()
    {
        return $this->hasMany(EmergencyInformation::class); 
    }

    public function kontrakKaryawan()
    {
        return $this->hasMany(KontrakKaryawan::class, 'karyawan_id');
    }

        public function kontrakTerakhir()
    {
        return $this->hasOne(KontrakKaryawanTerakhir::class, 'karyawan_id');
    }

        public function saldoCuti()
    {
        return $this->hasMany(\App\Models\SaldoCutisView::class, 'karyawan_id');
    }

        public function saldoCutiTerbaru()
    {
        return $this->hasOne(\App\Models\SaldoCutisView::class, 'karyawan_id')
                    ->where('status_periode', 'aktif');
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
