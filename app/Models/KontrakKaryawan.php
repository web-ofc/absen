<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakKaryawan extends Model
{
    use HasFactory;

     protected $guarded = ['id'];

       public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
      public function createdBy()
    {
        return $this->belongsTo(User::class,'created_by_id');
    }
     public function updatedBy()
    {
        return $this->belongsTo(User::class,'updated_by_id');
    }
     public function jenisKontrak()
    {
        return $this->belongsTo(JenisKontrak::class,'jenis_kontrak_id');
    }
}
