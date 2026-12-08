<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakKaryawanTerakhir extends Model
{
    use HasFactory;

    
     // Gunakan view sebagai table
    protected $table = 'v_kontrak_karyawan_terakhir';

    protected $guarded = ['id'];
}
