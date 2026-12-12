<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Garde-fou : les tests vident et recréent la base. Ils refusent de démarrer s'ils ne sont pas
     * sur une base dont le nom finit par « _test » (ex. config mise en cache par « php artisan optimize »,
     * qui ignore phpunit.xml et pointerait sur la vraie base).
     */
    protected function setUpTraits()
    {
        $conn = config('database.default');
        $db = (string) config("database.connections.{$conn}.database");
        if (! $this->app->environment('testing') || ! str_ends_with($db, '_test')) {
            throw new RuntimeException("Tests arrêtés : base « {$db} » (env ".$this->app->environment().'). '
                .'Seule une base *_test est autorisée. Lancez « php artisan config:clear » avant les tests.');
        }

        return parent::setUpTraits();
    }
}
