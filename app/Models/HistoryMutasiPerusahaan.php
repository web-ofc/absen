<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryMutasiPerusahaan extends Model
{
    use HasFactory;

     protected $table = 'v_history_mutasi_perusahaan';
    
    public $timestamps = false;
    
    protected $primaryKey = 'id';
    
    protected $guarded = [];
}
