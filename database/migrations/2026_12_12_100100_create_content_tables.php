<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contenu éditable : expériences, menus (petit-déjeuner / déjeuner / dîner), lieux « Explorer »,
 * avis, FAQ, réglages et journal d'activité.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 120);
            $table->string('summary', 255)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('duration_label', 40)->nullable(); // ex. « 4 plats » à la place de la durée
            $table->unsignedBigInteger('price_cents');
            $table->string('price_unit', 20)->default('per_person');
            $table->unsignedTinyInteger('max_people')->nullable();
            $table->boolean('is_bookable_as_extra')->default(true);
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_published', 'position']);
        });
        DB::statement("ALTER TABLE experiences ADD CONSTRAINT experiences_chk CHECK (duration_minutes > 0 AND price_unit IN ('per_person','per_group','per_vehicle') AND (max_people IS NULL OR max_people > 0))");

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('meal_type', 20);
            $table->string('name', 120);
            $table->string('intro', 255)->nullable();
            $table->time('served_from')->nullable();
            $table->time('served_until')->nullable();
            $table->unsignedBigInteger('price_cents')->nullable(); // menu à prix fixe ; NULL = à la carte
            $table->boolean('is_included_in_stay')->default(false);
            $table->string('booking_note', 255)->nullable(); // ex. « Sur réservation avant 14 h »
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['meal_type', 'is_published', 'position']);
        });
        DB::statement("ALTER TABLE menus ADD CONSTRAINT menus_chk CHECK (meal_type IN ('breakfast','lunch','dinner') AND (served_from IS NULL OR served_until IS NULL OR served_until > served_from))");

        Schema::create('menu_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['menu_id', 'position']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_section_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('name_ar', 160)->nullable();
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('price_cents')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_available')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['menu_section_id', 'position']);
        });

        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique(); // utilisé par le plan interactif du thème
            $table->string('name', 120);
            $table->string('category', 40)->nullable();
            $table->unsignedSmallInteger('travel_minutes');
            $table->string('travel_mode', 10)->default('walk');
            $table->string('map_url', 500)->nullable();
            $table->string('description', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'position']);
        });
        DB::statement("ALTER TABLE places ADD CONSTRAINT places_chk CHECK (travel_minutes > 0 AND travel_mode IN ('walk','taxi'))");

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('author', 120);
            $table->string('origin', 120)->nullable(); // ex. « Lyon, 4 nuits, avril »
            $table->text('body');
            $table->string('source', 40)->nullable(); // Google, Booking, TripAdvisor…
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_chk CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)');

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('answer');
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject_type', 120);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['activity_log', 'settings', 'faqs', 'reviews', 'places', 'menu_items', 'menu_sections', 'menus', 'experiences'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
