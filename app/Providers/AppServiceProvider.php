<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Settings;
use Carbon\CarbonImmutable;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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

        // Recherche dans les tableaux de l'admin : réponse 250 ms après la frappe (500 ms par défaut).
        Table::configureUsing(fn (Table $table) => $table->searchDebounce('250ms'));

        // Hors production : lazy loading (N+1), attributs inconnus et affectation silencieuse = exception.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Migrations destructrices interdites en production.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Anti-spam du formulaire de réservation.
        RateLimiter::for('booking', fn (Request $r) => Limit::perMinute(6)->by((string) $r->ip()));
    }
}
