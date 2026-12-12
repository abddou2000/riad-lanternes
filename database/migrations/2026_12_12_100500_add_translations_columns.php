<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Version anglaise : une colonne JSON `translations` {"en": {"champ": "texte"}} par table de contenu.
 * Le français reste dans les colonnes normales (langue de référence, toujours remplie).
 */
return new class extends Migration
{
    private const TABLES = ['rooms', 'amenities', 'experiences', 'menus', 'menu_sections', 'menu_items', 'places', 'faqs'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('translations'));
        }
    }
};
