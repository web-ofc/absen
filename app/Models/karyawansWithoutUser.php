<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class karyawansWithoutUser extends Model
{
    use HasFactory;

      // Pakai view sebagai table
    protected $table = 'karyawans_without_users';

    // View = read only, matikan timestamps
    public $timestamps = false;
}
