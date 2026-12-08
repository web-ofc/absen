<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbsensiCutiSetengahHari extends Model
{
    use HasFactory;

    
    protected $guarded = ['id'];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

     public function geozone()
    {
        return $this->belongsTo(Geozone::class);
    }
      public function updatedBy()
    {
        return $this->belongsTo(User::class,'updated_by_id');
    }
}
