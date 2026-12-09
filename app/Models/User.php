<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles; // <-- Pastikan baris ini sudah benar
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
   protected $guarded = ['id'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'face_mobile_submitted_at' => 'datetime',
        'face_mobile_reviewed_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'face_descriptor',
        'face_descriptor_mobile',
        'face_descriptor_mobile_pending',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */


    public function workSchedule()
    {
        return $this->belongsTo(WorkSchedule::class, 'work_schedule_id');
    }

        public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    // app/Models/Karyawan.php

    // Relasi ke tabel detail (One-to-Many)
    public function dataKeluarga()
    {
        // Mengacu ke tabel detail_keluargas dengan Foreign Key 'karyawan_id'
        return $this->hasMany(DataKeluarga::class); 
    }

    public function susunanKeluarga()
    {
        return $this->hasMany(SusunanKeluarga::class); 
    }

    public function riwayatPendidikan()
    {
        return $this->hasMany(RiwayatPendidikan::class); 
    }

    public function pengalamanKerja()
    {
        return $this->hasMany(PengalamanKerja::class); 
    }

    public function emergencyInformation()
    {
        // Asumsi tabel ini juga One-to-Many (banyak kontak darurat)
        return $this->hasMany(EmergencyInformation::class); 
    }

    /**
     * Relasi many-to-many ke Geozone
     */
    public function geozones()
    {
        return $this->belongsToMany(Geozone::class, 'user_geozones', 'user_id', 'geozone_id');
    }

     public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

     public function attendances()
    {
        return $this->hasMany(Attendance::class, 'user_id', 'id');
    }

     /**
     * Get the user's profile photo URL.
     */
    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return asset('storage/' . $this->photo);
        }
        
        return asset('assets/media/svg/avatars/blank.svg');
    }

    /**
     * Get the user's initials.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';
        
        foreach ($words as $word) {
            $initials .= strtoupper(substr($word, 0, 1));
        }
        
        return substr($initials, 0, 2);
    }

    /** @var array<string, mixed> Per-request memoization untuk helper status harian */
    private array $dailyFlagsMemo = [];

    /**
     * Cek apakah user memiliki jadwal WFH hari ini
     *
     * @return bool
     */
    public function hasWFHScheduleToday()
    {
        if (!$this->karyawan_id) {
            return false;
        }

        if (!array_key_exists('wfh_today', $this->dailyFlagsMemo)) {
            $today = Carbon::today()->format('Y-m-d');
            $this->dailyFlagsMemo['wfh_today'] = DB::table('pengajuan_work_from_home_planners')
                ->where('karyawan_id', $this->karyawan_id)
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->exists();
        }

        return $this->dailyFlagsMemo['wfh_today'];
    }

    public function hasOutsideZonecheduleToday()
    {
        if (!$this->karyawan_id) {
            return false;
        }

        if (!array_key_exists('outside_today', $this->dailyFlagsMemo)) {
            $today = Carbon::today()->format('Y-m-d');
            $this->dailyFlagsMemo['outside_today'] = DB::table('outside_zones')
                ->where('karyawan_id', $this->karyawan_id)
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->where('status', 'approved')
                ->exists();
        }

        return $this->dailyFlagsMemo['outside_today'];
    }

    /**
     * Dapatkan semua jadwal WFH yang aktif (hari ini atau masa depan)
     * 
     * @return \Illuminate\Support\Collection
     */
    public function getActiveWFHSchedules()
    {
        if (!$this->karyawan_id) {
            return collect([]);
        }

        $today = Carbon::today()->format('Y-m-d');
        
        return DB::table('pengajuan_work_from_home_planners')
            ->where('karyawan_id', $this->karyawan_id)
            ->where('end_date', '>=', $today)
            ->orderBy('start_date', 'asc')
            ->get();
    }

    /**
     * Cek apakah user memiliki jadwal WFH pada tanggal tertentu
     * 
     * @param string|Carbon $date
     * @return bool
     */
    public function hasWFHScheduleOnDate($date)
    {
        if (!$this->karyawan_id) {
            return false;
        }

        $checkDate = $date instanceof Carbon ? $date->format('Y-m-d') : $date;
        
        return DB::table('pengajuan_work_from_home_planners')
            ->where('karyawan_id', $this->karyawan_id)
            ->where('start_date', '<=', $checkDate)
            ->where('end_date', '>=', $checkDate)
            ->exists();
    }

    /**
     * Dapatkan jadwal WFH yang aktif saat ini (jika ada)
     * 
     * @return object|null
     */
    public function getCurrentWFHSchedule()
    {
        if (!$this->karyawan_id) {
            return null;
        }

        $today = Carbon::today()->format('Y-m-d');
        
        return DB::table('pengajuan_work_from_home_planners')
            ->where('karyawan_id', $this->karyawan_id)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();
    }

    // App/Models/User.php
    public function hasWfhHistory()
    {
        if (!$this->karyawan_id) {
            return false;
        }

        if (!array_key_exists('wfh_history', $this->dailyFlagsMemo)) {
            $this->dailyFlagsMemo['wfh_history'] = \App\Models\PengajuanWorkFromHome::where('karyawan_id', $this->karyawan_id)
                ->exists();
        }

        return $this->dailyFlagsMemo['wfh_history'];
    }
}
