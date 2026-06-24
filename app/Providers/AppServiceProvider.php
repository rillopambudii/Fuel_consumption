<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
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
        // MySQL lawas (mis. InfinityFree) batas panjang index 1000 byte;
        // utf8mb4 x varchar(255) = 1020 byte. Batasi default ke 191 (764 byte).
        Schema::defaultStringLength(191);
    }
}
