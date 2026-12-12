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
        Artisan::call('migrate:rollback', ['--step' => 4]);
        $this->assertFalse(Schema::hasTable('room_nights'));
        $this->assertFalse(Schema::hasTable('rooms'));
        Artisan::call('migrate');
        $this->assertTrue(Schema::hasTable('room_nights'));
        $this->assertTrue(Schema::hasColumn('users', 'role'));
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
