<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Redimensionnement systématique des images uploadées (audit perf/
 * attractivité, 02/12/2026 — voir TECHNICAL_DOCUMENTATION.md) : avant ce
 * chantier, chaque photo (annuaire, annonces) était servie TELLE QUELLE,
 * taille/poids d'origine (souvent plusieurs Mo pour une photo de téléphone),
 * aussi bien dans une vignette de 100px que sur la fiche détaillée.
 *
 * Deux formats, générés automatiquement à l'upload (file d'attente
 * `queue:work --stop-when-empty`, déjà en place — voir §14/§27 — donc
 * aucune infrastructure supplémentaire requise) :
 * - `card` : vignettes (grilles de fiches, cartes associées) — taille fixe
 *   4/3, jamais plus lourde qu'une vignette ne le nécessite. Recadrait
 *   auparavant en dur (`Fit::Crop`, demande client, 02/12/2026) — changé en
 *   `Fit::FillMax` + fond `#CC0000` le 10/12/2026 (demande client : "l'image
 *   n'est pas parlante avec 2 personnes avec les têtes coupées", même
 *   principe que aeromorning.com) : l'image entière est toujours visible,
 *   centrée, les bandes restantes (haut/bas si l'image est trop large,
 *   gauche/droite si elle est trop étroite) sont comblées par la couleur de
 *   marque plutôt que de couper la photo. `Fit::FillMax` ne suragrandit
 *   jamais une image plus petite que 640×480 (`DoNotUpsize`), elle reste
 *   alors simplement plus petite dans le cadre, toujours centrée.
 * - `display` : fiche détaillée/galerie plein écran — redimensionnée SANS
 *   recadrage NI canevas fixe (`Fit::Max`, l'image entière reste visible,
 *   dimensions variables selon le ratio d'origine) à une taille encore
 *   largement suffisante pour un écran, mais jamais la résolution brute
 *   d'upload. Inchangé par le correctif du 10/12/2026 : déjà sans recadrage,
 *   voir resources/views/components/ui/entity-image.blade.php pour le même
 *   traitement (fond `#CC0000` + `object-contain`) appliqué côté CSS quand
 *   cette conversion est affichée dans un cadre à ratio fixe.
 *
 * `format('webp')` : poids très inférieur à un JPEG à qualité visuelle
 * égale, supporté par tous les navigateurs ciblés par ce site. Conversion
 * à base de GD (confirmée présente en local et en production, voir
 * `ImageSanitizer` / TECHNICAL_DOCUMENTATION.md §26-27) — aucune dépendance
 * supplémentaire.
 *
 * Partagé par `Listing` (fiches annuaire) et `Classified` (annonces) — un
 * changement ici s'applique aux deux sans rien dupliquer. Les photos DÉJÀ
 * en ligne avant le 10/12/2026 gardent leur ancienne vignette `card`
 * (recadrée en dur) jusqu'à régénération explicite — voir
 * TECHNICAL_DOCUMENTATION.md pour la commande `media-library:regenerate`
 * lancée manuellement en production (hébergement mutualisé : des milliers
 * de fiches existantes, un retraitement systématique au déploiement serait
 * bien trop lourd pour tourner dans la fenêtre normale de déploiement).
 */
trait HasOptimizedMediaConversions
{
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->fit(Fit::FillMax, 640, 480, false, '#CC0000')
            ->format('webp')
            ->quality(80);

        $this->addMediaConversion('display')
            ->fit(Fit::Max, 1600, 1600)
            ->format('webp')
            ->quality(82);
    }
}
