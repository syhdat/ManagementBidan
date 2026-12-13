<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Super Admin: akses seluruh modul.
        Gate::before(fn ($user) => $user->hasRole('Super Admin') ? true : null);
    }
}
