<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Factures : numérotation continue par année (sans trou ni doublon), contenu figé à l'émission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('number', 20)->unique();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->json('seller');   // identité du riad au moment de l'émission
            $table->json('customer'); // client au moment de l'émission
            $table->json('lines');    // [{label, quantity, unit_cents, total_cents}]
            $table->unsignedInteger('total_cents');
            $table->unsignedSmallInteger('vat_rate_bp'); // 1000 = 10 %
            $table->char('currency', 3)->default('MAD');
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['year', 'sequence']);
        });
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_chk CHECK (sequence > 0 AND vat_rate_bp <= 10000)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
