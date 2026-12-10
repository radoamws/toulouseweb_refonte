<?php

namespace App\Console\Commands;

use App\Mail\PublishAttemptsDigest;
use App\Models\PublishAttempt;
use App\Services\Stats\PageViewService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Récapitulatif quotidien des 4 formulaires publics de dépôt (demande
 * client, 10/12/2026 : comprendre si les visiteurs reculent devant le
 * formulaire — tarif fiche payante, difficulté à le remplir...). Visites de
 * chaque page "Publier" via App\Services\Stats\PageViewService (déjà en
 * place, réutilisé tel quel — voir chaque Controller::create()) ;
 * soumissions réussies/échouées via App\Models\PublishAttempt (nouveau).
 * Envoyé au développeur SEUL (`services.publish_attempts_digest.email`),
 * jamais à l'équipe commerciale (même raisonnement que
 * SendPaymentAttemptsDigest).
 *
 * Lancée depuis le WebCron quotidien (voir App\Console\Commands\RunWebCron)
 * — pas de `Schedule::` en production, voir docblock de RunWebCron.
 */
class SendPublishAttemptsDigest extends Command
{
    protected $signature = 'publish:send-attempts-digest';

    protected $description = "Envoie au développeur un récapitulatif quotidien des 4 formulaires publics de dépôt (visites vs soumissions réussies/échouées)";

    /** @var array<string, string> entity_type (préfixe commun aux 2 tables) => libellé */
    private const ENTITY_TYPES = [
        PublishAttempt::TYPE_LISTING => 'Fiche annuaire',
        PublishAttempt::TYPE_CLASSIFIED => 'Annonce',
        PublishAttempt::TYPE_EVENT => 'Événement',
        PublishAttempt::TYPE_NEWS => 'Actualité',
    ];

    public function handle(PageViewService $pageViews): int
    {
        $email = config('services.publish_attempts_digest.email');

        if (! $email) {
            return self::SUCCESS;
        }

        $from = now()->subDay();
        $to = now();

        $funnel = [];
        foreach (self::ENTITY_TYPES as $entityType => $label) {
            $funnel[] = [
                'label' => $label,
                'visits' => $pageViews->totalCount($from, $to, "{$entityType}_create"),
                'succeeded' => PublishAttempt::where('entity_type', $entityType)->where('status', PublishAttempt::STATUS_SUCCEEDED)->whereBetween('created_at', [$from, $to])->count(),
                'failed' => PublishAttempt::where('entity_type', $entityType)->where('status', PublishAttempt::STATUS_FAILED)->whereBetween('created_at', [$from, $to])->count(),
            ];
        }

        $failedAttempts = PublishAttempt::where('status', PublishAttempt::STATUS_FAILED)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        try {
            Mail::to($email)->send(new PublishAttemptsDigest($funnel, $failedAttempts));
        } catch (Throwable $e) {
            Log::error('Échec de l\'envoi du digest quotidien des formulaires de dépôt', ['exception' => $e->getMessage()]);

            return self::SUCCESS; // Ne doit jamais faire échouer la chaîne webcron:run.
        }

        $this->info("Digest des formulaires de dépôt envoyé ({$failedAttempts->count()} échec(s)).");

        return self::SUCCESS;
    }
}
