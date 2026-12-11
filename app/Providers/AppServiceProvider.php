<?php

namespace App\Providers;

use App\Observers\SubmissionNotificationObserver;
use App\Services\UserContextCacheService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Notifikasi pengajuan & keputusan (web dan mobile) lewat satu observer.
        foreach ([
            \App\Models\PengajuanCuti::class,
            \App\Models\PengajuanSakit::class,
            \App\Models\IzinPulangCepat::class,
            \App\Models\OutsideZone::class,
            \App\Models\PengajuanWorkFromHome::class,
        ] as $model) {
            $model::observe(SubmissionNotificationObserver::class);
        }

        // Mutasi jabatan / perusahaan dari web HR → notif ke karyawan.
        \App\Models\MutasiJabatan::observe(\App\Observers\EmployeeMutationObserver::class);
        \App\Models\MutasiPerusahaan::observe(\App\Observers\EmployeeMutationObserver::class);
        \App\Models\KontrakKaryawan::observe(\App\Observers\EmployeeContractObserver::class);

        if (!is_dir(storage_path('app/public/photos'))) {
            Storage::disk('public')->makeDirectory('photos');
        }

        View::composer(
            ['layouts.sidebar', 'layouts.mobile-bottom-nav', 'dashboard.dashboard-user.dashboard'],
            function ($view) {
                if (Auth::check()) {
                    $view->with('navCtx', app(UserContextCacheService::class)->forUser(Auth::user()));
                }
            }
        );
    }
}
