<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_photos', function (Blueprint $t): void {
            $t->id();
            $t->string('title', 160)->nullable();
            $t->string('alt', 200)->nullable();
            $t->string('category', 20);
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('position')->default(0);
            $t->json('translations')->nullable();
            $t->timestamps();
            $t->index(['is_published', 'position']);
            $t->index('category');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE gallery_photos ADD CONSTRAINT gallery_photos_category_chk CHECK (category IN ('patio','chambres','salles-d-eau','terrasse','table','hammam','details','medina'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
    }
};
