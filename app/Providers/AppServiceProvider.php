<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Role;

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
        RateLimiter::for('publik', fn (Request $r) =>
        Limit::perMinute(10)->by($r->ip()));

        // Satu Gate per izin (config/izin.php); dipakai lewat can:... / @can / $user->can(...)
        foreach (Role::semuaIzin() as $izin) {
            Gate::define($izin, fn ($user) => $user->bisa($izin));
        }
    }
}
