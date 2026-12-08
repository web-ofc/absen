<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskListProgress extends Model
{
    use HasFactory;

    
    protected $guarded = ['id'];


    // Relasi ke karyawan yang mengajukan task
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    // Relasi ke karyawan yang di-CC
    public function ccKaryawan()
    {
        return $this->belongsTo(Karyawan::class, 'cc_karyawan_id');
    }

    // Relasi ke atasan yang approve
    public function atasan()
    {
        return $this->belongsTo(Karyawan::class, 'atasan_id');
    }

    // Di App\Models\TaskListProgress.php

    public function referenceTask()
    {
        return $this->belongsTo(TaskListProgress::class, 'reference_id');
    }

    public function forwardedTasks()
    {
        return $this->hasMany(TaskListProgress::class, 'reference_id');
    }
    
}
