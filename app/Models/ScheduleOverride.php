<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleOverride extends Model
{
    use HasFactory;
    
    protected $guarded = ['id'];

     public function WorkSchedule()
    {
        return $this->belongsTo(WorkSchedule::class,'work_schedule_id');
    }
}
