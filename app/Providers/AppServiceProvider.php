<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        // Dates immuables partout : pas d'effet de bord sur les dates de séjour.
        Date::use(CarbonImmutable::class);

        // Hors production : lazy loading (N+1), attributs inconnus et affectation silencieuse = exception.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Migrations destructrices interdites en production.
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
