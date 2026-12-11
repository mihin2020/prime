<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Date;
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
        // Le super-administrateur dispose de tous les droits (CDC §4.1).
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        Date::setLocale('fr');
    }
}
