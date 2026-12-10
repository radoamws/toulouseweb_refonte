<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Historique des soumissions des 4 formulaires publics de dépôt (demande
 * client, 10/12/2026 : comprendre si les visiteurs reculent devant le
 * formulaire — tarif fiche payante, difficulté à le remplir...). Les VISITES
 * de la page "Publier" elle-même sont déjà couvertes par l'infrastructure
 * existante App\Services\Stats\PageViewService (entity_type
 * '{type}_create', voir chaque Controller::create()) — cette table ne
 * couvre que l'ISSUE de la soumission (POST), pas son affichage (GET).
 * Consommé par App\Console\Commands\SendPublishAttemptsDigest.
 */
class PublishAttempt extends Model
{
    public const TYPE_LISTING = 'etablissement';

    public const TYPE_CLASSIFIED = 'annonce';

    public const TYPE_EVENT = 'evenement';

    public const TYPE_NEWS = 'actualite';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['entity_type', 'status', 'email', 'note'];

    public static function logFor(string $entityType, string $status, ?string $email = null, ?string $note = null): self
    {
        return self::create([
            'entity_type' => $entityType,
            'status' => $status,
            'email' => $email,
            'note' => $note,
        ]);
    }

    public function entityTypeLabel(): string
    {
        return match ($this->entity_type) {
            self::TYPE_LISTING => 'Fiche annuaire',
            self::TYPE_CLASSIFIED => 'Annonce',
            self::TYPE_EVENT => 'Événement',
            self::TYPE_NEWS => 'Actualité',
            default => $this->entity_type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUCCEEDED => 'Publié',
            self::STATUS_FAILED => 'Échoué',
            default => $this->status,
        };
    }
}
