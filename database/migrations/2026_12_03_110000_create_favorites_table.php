<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Favoris/liste de suivi (chantier "optimisations" du 26/11/2026, 5e/5,
 * demande explicite du client : un vrai compte utilisateur, pas une
 * solution sans compte comme les alertes de recherche §92). Réutilise le
 * compte `App\Models\Editor` DÉJÀ existant (inscription/connexion/mot de
 * passe oublié en libre-service depuis le 17/11/2026, voir
 * `create_editors_table`) plutôt que de créer un second système de comptes
 * en parallèle — un éditeur est déjà un vrai compte utilisateur public,
 * simplement pensé jusqu'ici pour gérer SES propres publications
 * (`Editor::listings()`/etc.) ; les favoris étendent le même compte à DU
 * CONTENU APPARTENANT À D'AUTRES.
 *
 * Polymorphe (`favoritable_type`/`favoritable_id`) : un favori peut pointer
 * vers Listing, Event, News ou Classified (voir
 * App\Models\Concerns\Favoritable, appliqué aux 4 mêmes modèles que
 * App\Services\Search\UnifiedSearchService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('editor_id')->constrained()->cascadeOnDelete();
            $table->string('favoritable_type');
            $table->unsignedBigInteger('favoritable_id');
            $table->timestamps();

            $table->unique(['editor_id', 'favoritable_type', 'favoritable_id'], 'favorites_unique_per_editor');
            $table->index(['favoritable_type', 'favoritable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
