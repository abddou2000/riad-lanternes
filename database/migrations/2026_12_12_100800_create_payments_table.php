<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paiements en ligne (acompte). Une ligne par tentative ; provider_ref unique = un retour banque traité une seule fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('provider', 20);
            $table->string('order_id', 40)->unique();      // notre identifiant envoyé à la banque
            $table->string('provider_ref', 120)->nullable()->unique(); // identifiant de la banque / Stripe
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('MAD');
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable(); // dernière réponse reçue (sans données de carte)
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_chk CHECK (amount_cents > 0 AND status IN ('pending','succeeded','failed','refunded'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
