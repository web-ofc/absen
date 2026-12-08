<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyAttendanceLog extends Model
{
    use HasFactory;

     

     protected $table = 'v_daily_attendance_log';

    protected $guarded = ['id'];
}
