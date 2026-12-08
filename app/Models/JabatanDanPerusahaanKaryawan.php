<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JabatanDanPerusahaanKaryawan extends Model
{
    use HasFactory;

     // Gunakan view sebagai table
    protected $table = 'v_karyawan_jabatan_and_perusahaan_new';

    protected $guarded = ['id'];
}
