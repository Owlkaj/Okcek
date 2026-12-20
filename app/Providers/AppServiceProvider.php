<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Nama toko aktif dibagikan ke seluruh view tanpa query berulang per baris data.
        View::composer('*', function ($view): void {
            $user = Auth::user();

            $namaTokoAktif = $user instanceof User
                ? $user->namaToko()
                : null;

            $view->with('namaTokoAktif', $namaTokoAktif);
        });
    }
}
