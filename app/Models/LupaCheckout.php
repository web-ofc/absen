<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LupaCheckout extends Model
{
    use HasFactory;

    
    protected $table = 'v_lupa_checkout';

    protected $guarded = ['id'];
}
