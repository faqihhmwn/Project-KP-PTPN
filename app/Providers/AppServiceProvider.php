<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(191);

        // View obat dipakai unit dan admin; awalan nama route-nya mengikuti akun yang login
        View::composer('obat.*', fn ($view) => $view->with('rute', Auth::guard('admin')->check() ? 'admin.obat.' : 'obat.'));
    }
}
