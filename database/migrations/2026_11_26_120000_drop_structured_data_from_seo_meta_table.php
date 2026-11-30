<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit SEO, 26/11/2026 : `structured_data` n'a jamais été exposé dans
 * aucun formulaire Filament ni rendu dans aucune vue (vérifié par grep) —
 * un champ mort depuis sa création. Chaque entité génère déjà son propre
 * JSON-LD directement dans sa vue `show.blade.php` (voir
 * annuaire/show.blade.php, agenda/show.blade.php, etc.).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            $table->dropColumn('structured_data');
        });
    }

    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            $table->json('structured_data')->nullable();
        });
    }
};
