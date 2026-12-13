<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Campagne de test n°2 : trous trouvés par l'audit automatique du schéma (SchemaIntegrityTest).
return new class extends Migration
{
    private const STATUSES = "'pending','confirmed','checked_in','completed','cancelled','expired','no_show'";

    public function up(): void
    {
        Schema::table('experience_bookings', fn (Blueprint $t) => $t->unique('public_token'));
        DB::statement("ALTER TABLE experience_bookings ADD CONSTRAINT experience_bookings_price_chk CHECK (
            price_unit IN ('per_person','per_group','per_vehicle')
            AND unit_price_cents > 0
            AND ((price_unit = 'per_person' AND total_cents = unit_price_cents * people)
              OR (price_unit <> 'per_person' AND total_cents = unit_price_cents)))");
        DB::statement('ALTER TABLE booking_status_history ADD CONSTRAINT booking_status_history_chk CHECK (
            to_status IN ('.self::STATUSES.') AND (from_status IS NULL OR from_status IN ('.self::STATUSES.')))');
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_total_chk CHECK (total_cents > 0)');
        DB::statement("ALTER TABLE ical_feeds ADD CONSTRAINT ical_feeds_status_chk CHECK (last_status IS NULL OR last_status IN ('ok','conflict','error'))");
        DB::statement("ALTER TABLE reviews ADD CONSTRAINT reviews_source_chk CHECK (source IS NULL OR source IN ('Google','Booking','TripAdvisor','Airbnb','Direct','Exemple'))");
        foreach (['bookings', 'experience_bookings', 'invoices', 'payments'] as $t) {
            DB::statement("ALTER TABLE {$t} ADD CONSTRAINT {$t}_currency_chk CHECK (currency = 'MAD')");
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'experience_bookings', 'invoices', 'payments'] as $t) {
            DB::statement("ALTER TABLE {$t} DROP CONSTRAINT {$t}_currency_chk");
        }
        DB::statement('ALTER TABLE reviews DROP CONSTRAINT reviews_source_chk');
        DB::statement('ALTER TABLE ical_feeds DROP CONSTRAINT ical_feeds_status_chk');
        DB::statement('ALTER TABLE invoices DROP CONSTRAINT invoices_total_chk');
        DB::statement('ALTER TABLE booking_status_history DROP CONSTRAINT booking_status_history_chk');
        DB::statement('ALTER TABLE experience_bookings DROP CONSTRAINT experience_bookings_price_chk');
        Schema::table('experience_bookings', fn (Blueprint $t) => $t->dropUnique(['public_token']));
    }
};
