<?php

namespace App\Providers;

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
