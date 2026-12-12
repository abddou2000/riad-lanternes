<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sprint P2 : index pour le filtre par défaut de l'admin (« à venir et en cours ») et les pastilles du menu.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->index('check_out'));
        Schema::table('experience_bookings', fn (Blueprint $t) => $t->index('status'));
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropIndex(['check_out']));
        Schema::table('experience_bookings', fn (Blueprint $t) => $t->dropIndex(['status']));
    }
};
