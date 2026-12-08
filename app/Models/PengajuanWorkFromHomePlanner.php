<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanWorkFromHomePlanner extends Model
{
    use HasFactory;

     protected $guarded = ['id'];

     protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Accessor untuk jumlah hari
    public function getJumlahHariAttribute()
    {
        if ($this->start_date && $this->end_date) {
            return $this->start_date->diffInDays($this->end_date) + 1;
        }
        return 0;
    }

    // Relation
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class);
    }
}
