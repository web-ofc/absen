<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MutasiJabatan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

       /**
     * Relasi ke Karyawan yang dimutasi
     */
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    /**
     * Relasi ke Jabatan sebelum mutasi
     */
    public function jabatanLama()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_lama_id');
    }

    /**
     * Relasi ke Jabatan setelah mutasi
     */
    public function jabatanBaru()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_baru_id');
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
