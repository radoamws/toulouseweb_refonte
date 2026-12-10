<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des soumissions des 4 formulaires publics de dépôt (annonce,
 * événement, fiche annuaire, actualité) — demande client, 10/12/2026 :
 * comprendre si les visiteurs reculent devant le formulaire (tarif fiche
 * payante, difficulté à le remplir...). Voir App\Models\PublishAttempt et
 * TECHNICAL_DOCUMENTATION.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publish_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->string('status');
            $table->string('email')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publish_attempts');
    }
};
