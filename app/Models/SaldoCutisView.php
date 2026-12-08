<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaldoCutisView extends Model
{
    use HasFactory;

    // Gunakan view sebagai table
    protected $table = 'saldo_cutis_view';
    
    // View tidak punya primary key biasa, tapi kita set composite
    protected $primaryKey = 'karyawan_id';
    public $incrementing = false;
    
    // View tidak bisa di-insert/update/delete
    public $timestamps = false;
    
    // Cast tipe data
    protected $casts = [
        'masa_kerja_tahun' => 'integer',
        'bonus_masa_kerja' => 'float',
        'jatah_tahunan' => 'float',
        'jatah_berjalan' => 'float',
        'additional_cuti' => 'float',
        'balance_cuti' => 'float',
        'cuti_terpakai' => 'float',
        'sisa_cuti' => 'float',
    ];

    // Relasi ke Karyawan
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    // Relasi ke Periode
    public function periodeCuti()
    {
        return $this->belongsTo(PeriodeCuti::class, 'periode_cuti_id');
    }
}
