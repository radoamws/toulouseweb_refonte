<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige un bug réel signalé par le client (02/12/2026) : "toutes les
 * images des annuaires sont devenues les images par défaut (la
 * coccinelle)". Cause : la rectification du 25/11/2026
 * (`add_annual_renewal_fields_to_listings_table`, TECHNICAL_DOCUMENTATION.md
 * §83) a rendu `Listing::isPaid()`/`hasPremiumFeatures()` dépendants de
 * `premium_until` dans le futur — `tier = 'paid'` seul ne suffit plus. Mais
 * la migration du 24/11/2026 (`add_stripe_payment_fields_to_listings_table`)
 * avait volontairement laissé `premium_until` à NULL pour TOUTES les fiches
 * déjà existantes à l'époque, y compris les fiches migrées avec
 * `tier = 'paid'` (vrais clients payants de l'ancien site,
 * `t_article.payant = 1`, voir MigrateListings::handle()). Résultat : dès
 * le déploiement de la rectification, chaque fiche historiquement payante
 * s'est retrouvée traitée comme un abonnement déjà expiré
 * (`Listing::isLapsedPaid()` = true), perdant instantanément photo,
 * description, galerie, site web et réservation — jamais aucun vrai
 * paiement/renouvellement n'avait pu se produire entre-temps pour les en
 * sortir.
 *
 * Correctif : offrir à ces fiches une vraie première échéance annuelle (+1
 * an à partir d'aujourd'hui), exactement ce qu'aurait fait un admin passant
 * manuellement `tier` à `paid` via ListingResource (voir
 * Listing::booted()) — plutôt que de les laisser traitées comme expirées
 * sans qu'aucune relance n'ait jamais été possible. N'affecte que les
 * fiches `tier = 'paid'` dont `premium_until` est encore NULL (une fiche
 * déjà payée/renouvelée depuis n'est jamais rejouée).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('listings')
            ->where('tier', 'paid')
            ->whereNull('premium_until')
            ->update(['premium_until' => now()->addYear(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Pas de rollback sûr : impossible de distinguer après coup les
        // fiches corrigées ici d'une fiche légitimement payée entre-temps.
    }
};
