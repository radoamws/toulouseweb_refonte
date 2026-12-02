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
 * - `card` : vignettes (grilles de fiches, cartes associées) — recadrée
 *   4/3 à une taille fixe, jamais plus lourde qu'une vignette ne le
 *   nécessite.
 * - `display` : fiche détaillée/galerie plein écran — redimensionnée SANS
 *   recadrage (`Fit::Max`, l'image entière reste visible) à une taille
 *   encore largement suffisante pour un écran, mais jamais la résolution
 *   brute d'upload.
 *
 * `format('webp')` : poids très inférieur à un JPEG à qualité visuelle
 * égale, supporté par tous les navigateurs ciblés par ce site. Conversion
 * à base de GD (confirmée présente en local et en production, voir
 * `ImageSanitizer` / TECHNICAL_DOCUMENTATION.md §26-27) — aucune dépendance
 * supplémentaire.
 */
trait HasOptimizedMediaConversions
{
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->fit(Fit::Crop, 640, 480)
            ->format('webp')
            ->quality(80);

        $this->addMediaConversion('display')
            ->fit(Fit::Max, 1600, 1600)
            ->format('webp')
            ->quality(82);
    }
}
