<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanCutiTambahan extends Model
{
    protected $fillable = ['min_tahun', 'jumlah_hari', 'berlaku_mulai_tahun', 'keterangan'];

    protected $casts = [
        'min_tahun' => 'integer',
        'jumlah_hari' => 'float',
        'berlaku_mulai_tahun' => 'integer',
    ];
}
