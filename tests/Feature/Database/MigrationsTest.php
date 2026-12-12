<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_migrations_are_reversible(): void
    {
        $tables = ['payments', 'experience_bookings', 'invoices', 'ical_feeds', 'room_nights', 'bookings', 'rooms', 'menus'];
        // chaque down() est exécuté, du plus récent au plus ancien
        $this->assertSame(0, Artisan::call('migrate:reset'));
        foreach ($tables as $t) {
            $this->assertFalse(Schema::hasTable($t), $t);
        }
        $this->assertSame(0, Artisan::call('migrate'));
        foreach ($tables as $t) {
            $this->assertTrue(Schema::hasTable($t), $t);
        }
        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertTrue(Schema::hasColumn('rooms', 'translations'));
        // et une deuxième fois : les migrations sont rejouables
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--step' => 5]));
        $this->assertSame(0, Artisan::call('migrate'));
    }

    public function test_seeders_load_the_theme_content(): void
    {
        $this->seed();
        $this->assertDatabaseCount('rooms', 7);
        $this->assertDatabaseCount('room_units', 7);
        $this->assertDatabaseCount('experiences', 4);
        $this->assertDatabaseCount('menus', 3);
        $this->assertDatabaseCount('places', 9);
    }
}
