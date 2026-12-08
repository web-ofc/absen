<?php

namespace App\Providers;
use App\Models\Karyawan;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // admin manage
        Gate::define('dashboard-admin', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-users', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-geozones', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-workschedules', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-companies', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-jabatan', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-mutasijabatan', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-mutasiperusahaan', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-public-holiday', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-karyawan', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-karyawanalpha', function ($user) {
            return in_array($user->role, ['admin']);
        });
       
        Gate::define('manage-cutis', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-periodecutis', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-kontrak', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-metrix-kehadiran', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-saldocuti', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        Gate::define('manage-jeniskontrak', function ($user) {
            return in_array($user->role, ['admin']);
        });
        Gate::define('manage-hiring', function ($user) {
            return in_array($user->role, ['admin']);
        });

         Gate::define('manage-balancecuti', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('manage-ptkp', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('karyawan-ptkphistories', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('jenis-ters', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('range-brutos', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('manage-scheduleoverrides', function ($user) {
            return in_array($user->role, ['admin']);
        });
         Gate::define('manage-announcement', function ($user) {
            return in_array($user->role, ['admin']);
        });

        
        Gate::define('manage-dailylog', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        

        Gate::define('view-team-reports', function ($user) {
            return $user->karyawan?->is_atasan == true || 
                $user->karyawan?->bawahan()->count() > 0;
        });
        

        // admin & user
        Gate::define('manage-attendances', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        Gate::define('manage-pengajuan-sakit', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        Gate::define('manage-pengajuan-cuti', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        Gate::define('manage-pengajuanwfh', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        Gate::define('manage-jabatan-perusahaan-karyawan', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
         Gate::define('manage-outsidezones', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        
        Gate::define('manage-attendances-input-by-admin', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        
        Gate::define('manage-empolyee-summary', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        
        Gate::define('manage-tasklist', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
       
        Gate::define('pengajuan-work-from-home-planners', function ($user) {
            // Admin selalu boleh
            if ($user->role === 'admin') {
                return true;
            }

            // Ambil data karyawan dari relasi di users
            $karyawan = $user->karyawan; // <-- kalau relasi sudah dibuat di model User
            if (!$karyawan) {
                return false;
            }

            $punyaBawahan = Karyawan::where('atasan_id', $karyawan->id)->exists();

            return $punyaBawahan;
        });

        Gate::define('manage-lupacheckout', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        
        Gate::define('manage-kesehatan', function ($user) {
            return in_array($user->role, ['admin','user']);
        });
        
        // user
        Gate::define('dashboard-user', function ($user) {
            return in_array($user->role, ['user']);
        });
        Gate::define('profile-user', function ($user) {
            return in_array($user->role, ['user']);
        });
        Gate::define('report-attendance-user', function ($user) {
            return in_array($user->role, ['user']);
        });
        Gate::define('report-attendance-user', function ($user) {
            return in_array($user->role, ['user']);
        });

        // calon karyawan
        Gate::define('calon-karyawan', function ($user) {
            return in_array($user->role, ['calon_karyawan']);
        });


        Gate::define('manage-payroll', function ($user) {
            return in_array($user->role, ['user']);
        });

        
    }
}
