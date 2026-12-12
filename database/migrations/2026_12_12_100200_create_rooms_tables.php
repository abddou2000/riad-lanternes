<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * rooms = la chambre telle qu'affichée (Nouara, Rommane…).
 * room_units = les chambres physiques réservables (le « nombre de chambres »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->string('name_ar', 80)->nullable();
            $table->string('type', 60);
            $table->unsignedSmallInteger('surface_m2')->nullable();
            $table->string('bed_setup', 80)->nullable();
            $table->unsignedTinyInteger('max_adults');
            $table->unsignedTinyInteger('max_children')->default(0);
            $table->unsignedTinyInteger('max_guests');
            $table->unsignedBigInteger('base_price_cents');
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('photo_alt', 255)->nullable();
            $table->string('photo_position', 20)->default('50% 50%');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_published', 'position']);
        });
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_chk CHECK (max_adults >= 1 AND max_guests >= max_adults AND max_guests <= max_adults + max_children AND base_price_cents > 0 AND (surface_m2 IS NULL OR surface_m2 > 0))');

        Schema::create('room_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('status', 20)->default('active');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['room_id', 'code']);
            $table->index(['room_id', 'status']);
        });
        DB::statement("ALTER TABLE room_units ADD CONSTRAINT room_units_chk CHECK (status IN ('active','maintenance','retired'))");

        Schema::create('room_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('label', 80)->nullable(); // ex. « Haute saison »
            $table->date('starts_on');
            $table->date('ends_on'); // exclu
            $table->unsignedBigInteger('price_cents');
            $table->unsignedTinyInteger('min_nights')->default(1);
            $table->timestamps();
            $table->index(['room_id', 'starts_on', 'ends_on']);
        });
        DB::statement('ALTER TABLE room_rates ADD CONSTRAINT room_rates_chk CHECK (ends_on > starts_on AND price_cents > 0 AND min_nights >= 1)');

        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('amenity_room', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->primary(['room_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        foreach (['amenity_room', 'amenities', 'room_rates', 'room_units', 'rooms'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
