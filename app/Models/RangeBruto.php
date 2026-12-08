<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RangeBruto extends Model
{
    use HasFactory;
     protected $guarded = ['id'];

     /**
     * Relasi ke JenisTer
     */
    public function jenisTer()
    {
        return $this->belongsTo(JenisTer::class, 'jenis_ter_id');
    }
}
