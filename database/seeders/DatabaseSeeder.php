<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@riad.local');
        if (! User::query()->where('email', $email)->exists()) {
            $password = (string) (env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false));
            User::query()->create(['name' => 'Administrateur', 'email' => $email, 'password' => $password, 'role' => 'admin']);
            $this->command?->info("Compte admin : {$email} / {$password} (à changer après la première connexion)");
        }

        $this->call(RiadContentSeeder::class);
        $this->call(EnglishContentSeeder::class);
        $this->call(GallerySeeder::class);
    }
}
