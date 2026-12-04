<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alertes email sur la recherche unifiée (chantier "optimisations" du
 * 26/11/2026, voir App\Http\Controllers\SearchController et
 * TECHNICAL_DOCUMENTATION.md) — même principe que `newsletter_subscribers`
 * (pas de compte utilisateur : un email + un lien de désinscription à un
 * clic suffisent).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            // Les mots-clés recherchés (ex. "brocante", "concert jazz") —
            // texte libre, même champ que le `?q=` de /recherche.
            $table->string('query');
            // 'active' / 'unsubscribed' — même convention que
            // newsletter_subscribers.status, pas de suppression physique.
            $table->string('status')->default('active');
            $table->string('unsubscribe_token', 64)->unique();
            // Dernière VÉRIFICATION (pas forcément un envoi — mis à jour
            // même quand rien ne correspond ce jour-là, voir
            // App\Console\Commands\SendSearchAlerts) — sert de borne basse
            // pour ne faire remonter QUE le contenu publié depuis la
            // dernière fois. NULL tant qu'aucune vérification n'a encore
            // eu lieu (on remonte alors depuis la création de l'alerte).
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['email', 'query']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_alerts');
    }
};
