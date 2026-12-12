<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Synchro iCal avec Booking.com / Airbnb : flux importés (→ blocages) et jetons d'export par unité.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_units', function (Blueprint $table) {
            $table->string('ical_token', 40)->nullable()->unique()->after('notes');
        });
        foreach (DB::table('room_units')->pluck('id') as $id) {
            DB::table('room_units')->where('id', $id)->update(['ical_token' => Str::random(40)]);
        }

        Schema::create('ical_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('url', 2000);
            $table->string('export_token', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_status', 20)->nullable();
            $table->text('last_error')->nullable();
            $table->json('conflicts')->nullable();
            $table->timestamps();
        });

        Schema::table('room_blocks', function (Blueprint $table) {
            $table->foreignId('ical_feed_id')->nullable()->after('created_by')->constrained()->nullOnDelete();
            $table->string('external_uid', 255)->nullable()->after('ical_feed_id');
            $table->unique(['ical_feed_id', 'external_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('room_blocks', function (Blueprint $table) {
            $table->dropForeign(['ical_feed_id']);
            $table->dropUnique(['ical_feed_id', 'external_uid']);
            $table->dropColumn(['ical_feed_id', 'external_uid']);
        });
        Schema::dropIfExists('ical_feeds');
        Schema::table('room_units', function (Blueprint $table) {
            $table->dropUnique(['ical_token']);
            $table->dropColumn('ical_token');
        });
    }
};
