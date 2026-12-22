<?php

namespace App\Providers;

use App\View\Composers\AdminNotificationComposer;
use App\View\Composers\SiswaLayoutComposer;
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
    public function boot(): void
    {
        View::composer('partials.admin-notifications', AdminNotificationComposer::class);

        // Data bersama untuk layout portal siswa: profil, notifikasi, dan link
        View::composer('layouts.siswa', SiswaLayoutComposer::class);
    }
}