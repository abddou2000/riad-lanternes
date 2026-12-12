<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Réservations.
 * Garantie anti-surréservation : room_nights UNIQUE(room_unit_id, night).
 * Les FK de room_nights sont RESTRICT : une nuit n'est jamais libérée « par effet de bord »,
 * seulement par une Action explicite (annulation, expiration, modification de dates).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 190)->index();
            $table->string('phone', 40)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('locale', 5)->default('fr');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('guest_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('adults');
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedBigInteger('rooms_total_cents');
            $table->unsignedBigInteger('extras_total_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->char('currency', 3)->default('MAD');
            $table->string('source', 20)->default('website');
            $table->string('arrival_time', 20)->nullable();
            $table->text('notes_guest')->nullable();
            $table->text('notes_internal')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->string('public_token', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'check_in']);
            $table->index(['status', 'expires_at']);
        });
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_chk CHECK (
            check_out > check_in
            AND adults >= 1
            AND status IN ('pending','confirmed','checked_in','completed','cancelled','expired','no_show')
            AND source IN ('website','phone','whatsapp','walk_in','ota')
            AND total_cents = rooms_total_cents + extras_total_cents
            AND (status <> 'pending' OR expires_at IS NOT NULL)
        )");

        Schema::create('booking_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_unit_id')->constrained()->restrictOnDelete();
            $table->string('room_name', 80); // snapshot
            $table->unsignedTinyInteger('nights');
            $table->unsignedBigInteger('subtotal_cents');
            $table->json('nightly_prices'); // snapshot {"2027-04-10": 140000, ...}
            $table->timestamps();
            $table->unique(['booking_id', 'room_unit_id']);
        });
        DB::statement('ALTER TABLE booking_rooms ADD CONSTRAINT booking_rooms_chk CHECK (nights >= 1 AND subtotal_cents > 0)');

        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_unit_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on'); // exclu
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE room_blocks ADD CONSTRAINT room_blocks_chk CHECK (ends_on > starts_on)');

        Schema::create('room_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_unit_id')->constrained()->restrictOnDelete();
            $table->date('night');
            $table->foreignId('booking_room_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('room_block_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['room_unit_id', 'night'], 'room_nights_unit_night_unique');
            $table->index('night');
        });
        DB::statement('ALTER TABLE room_nights ADD CONSTRAINT room_nights_owner_chk CHECK ((booking_room_id IS NULL) <> (room_block_id IS NULL))');

        Schema::create('booking_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('experience_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('label', 160); // snapshot
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedBigInteger('total_cents');
            $table->date('date')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE booking_extras ADD CONSTRAINT booking_extras_chk CHECK (quantity >= 1 AND total_cents = unit_price_cents * quantity)');

        Schema::create('booking_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('comment', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['booking_status_history', 'booking_extras', 'room_nights', 'room_blocks', 'booking_rooms', 'bookings', 'guests'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
