<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ListPtkp extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function jenisTer()
    {
        return $this->belongsTo(JenisTer::class, 'jenis_ter_id');
    }
}
