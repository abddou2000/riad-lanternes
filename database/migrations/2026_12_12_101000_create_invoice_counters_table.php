<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Compteur de factures : une ligne par année, verrouillée pendant l'attribution du numéro.
// Évite les verrous de plage sur `invoices` (blocages mutuels quand plusieurs factures partent au même instant).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_counters', function (Blueprint $t) {
            $t->unsignedSmallInteger('year')->primary();
            $t->unsignedInteger('last_sequence')->default(0);
        });
        // reprise des factures déjà émises
        foreach (DB::table('invoices')->selectRaw('year, MAX(sequence) as s')->groupBy('year')->get() as $r) {
            DB::table('invoice_counters')->insert(['year' => $r->year, 'last_sequence' => $r->s]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_counters');
    }
};
