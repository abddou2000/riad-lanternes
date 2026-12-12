<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Réservation d'une expérience seule (sans séjour) : demande confirmée ensuite par la réception.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('experiences', function (Blueprint $table) {
            $table->boolean('is_bookable_alone')->default(false)->after('is_bookable_as_extra');
            $table->unsignedSmallInteger('daily_capacity')->nullable()->after('max_people'); // personnes / jour, vide = illimité
        });

        Schema::create('experience_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('experience_id')->constrained()->restrictOnDelete();
            $table->foreignId('guest_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('time_slot', 20)->nullable();
            $table->unsignedSmallInteger('people');
            $table->string('label', 160); // titre au moment de la demande
            $table->unsignedInteger('unit_price_cents');
            $table->string('price_unit', 20);
            $table->unsignedInteger('total_cents');
            $table->char('currency', 3)->default('MAD');
            $table->string('status', 20)->default('pending');
            $table->text('notes_guest')->nullable();
            $table->text('notes_internal')->nullable();
            $table->string('public_token', 64);
            $table->uuid('idempotency_key')->unique();
            $table->timestamps();
            $table->index(['experience_id', 'date', 'status']);
        });
        DB::statement("ALTER TABLE experience_bookings ADD CONSTRAINT experience_bookings_chk CHECK (people >= 1 AND status IN ('pending','confirmed','cancelled','completed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_bookings');
        Schema::table('experiences', function (Blueprint $table) {
            $table->dropColumn(['is_bookable_alone', 'daily_capacity']);
        });
    }
};
