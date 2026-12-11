<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige 2 problèmes réels signalés par le client (11/12/2026, capture
 * d'écran à l'appui) sur les fiches annuaire "En attente de validation" :
 *
 * 1) "pourquoi les 'En attente de validation' sont en payant alors qu'aucun
 *    paiement n'est fait ?" — `MigrateListings::handle()` (migration du
 *    plan initial, voir TECHNICAL_DOCUMENTATION.md §10) copiait directement
 *    `t_article.payant` legacy vers `tier = 'paid'`, quel que soit le
 *    statut. Or `payant` sur l'ancien site ne reflétait qu'un CHOIX fait au
 *    dépôt (formule souhaitée), jamais une confirmation de paiement reçu —
 *    confirmé ici : zéro ligne dans `payment_attempts` pour la moindre
 *    fiche `pending`. Pour une fiche jamais validée (donc jamais vraiment
 *    mise en ligne, ni sur l'ancien site ni sur celui-ci), ce choix ne
 *    prouve aucun paiement réel. Seules les fiches `published`/`archived`
 *    (déjà vécues comme réellement en ligne à un moment, donc avec une
 *    confiance historique sur leur statut payant) restent inchangées ici.
 * 2) "pourquoi tant de doublons... à dédoublonner en prod" — vérifié que ce
 *    N'EST PAS un bug de `MigrateListings::handle()` (idempotent par
 *    `legacy_id`, voir docblock) : chaque doublon a un `legacy_id` DISTINCT
 *    — la base legacy (t_article) contenait déjà ces entrées en double
 *    AVANT même la migration (jamais nettoyées côté ancien site, toutes
 *    `statut = 2` donc jamais validées là-bas non plus). Dédoublonnage par
 *    (titre, téléphone) : conserve la fiche la plus complète du groupe
 *    (description/adresse/email/site renseignés), à défaut la plus
 *    ancienne (`legacy_id` le plus petit) ; les autres sont SUPPRIMÉES EN
 *    SOFT DELETE (`deleted_at`, restaurable depuis l'admin si une fiche
 *    s'avère à tort avoir été écartée).
 *
 * Utilise le query builder (`DB::table`), pas le modèle Eloquent
 * `Listing` : évite de déclencher les hooks de `Listing::booted()` (ex.
 * re-calcul automatique de `premium_until` dès que `tier` change) qui
 * perturberaient ce correctif ponctuel sur des données historiques.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('listings')
            ->where('status', 'pending')
            ->where('tier', 'paid')
            ->update(['tier' => 'free', 'paid_at' => null, 'premium_until' => null, 'updated_at' => now()]);

        $pending = DB::table('listings')
            ->where('status', 'pending')
            ->whereNull('deleted_at')
            ->get(['id', 'title', 'phone', 'description', 'address', 'email', 'website', 'legacy_id']);

        $completeness = fn ($listing) => collect([$listing->description, $listing->address, $listing->email, $listing->website])
            ->filter(fn ($value) => filled($value))
            ->count();

        $idsToDelete = $pending
            ->groupBy(fn ($listing) => mb_strtolower(trim($listing->title)).'|'.trim((string) $listing->phone))
            ->filter(fn ($group) => $group->count() > 1)
            ->flatMap(function ($group) use ($completeness) {
                $sorted = $group->sort(function ($a, $b) use ($completeness) {
                    return $completeness($b) <=> $completeness($a) ?: $a->legacy_id <=> $b->legacy_id;
                })->values();

                return $sorted->slice(1)->pluck('id');
            });

        if ($idsToDelete->isNotEmpty()) {
            DB::table('listings')->whereIn('id', $idsToDelete)->update(['deleted_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Pas de rollback sûr : impossible de distinguer après coup les
        // fiches corrigées/dédoublonnées ici d'une fiche légitimement
        // repassée payante ou recréée depuis (même raisonnement que
        // `2026_12_02_100000_backfill_premium_until_for_legacy_paid_listings`).
        // Les doublons supprimés restent restaurables individuellement
        // depuis l'admin (soft delete) si besoin.
    }
};
