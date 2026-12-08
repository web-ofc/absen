<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KaryawanPtkpHistory extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

     public function karyawan()
    {
        return $this->belongsTo(Karyawan::class,'karyawan_id');
    }
      public function ptkp()
    {
        return $this->belongsTo(ListPtkp::class,'ptkp_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
