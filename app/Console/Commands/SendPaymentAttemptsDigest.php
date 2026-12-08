<?php

namespace App\Console\Commands;

use App\Mail\PaymentAttemptsDigest;
use App\Models\PaymentAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Récapitulatif quotidien des tentatives de paiement Stripe (demande
 * client, 08/12/2026 : "je voudrais un log si le paiement avait été
 * bloqué ou pas") — voir App\Models\PaymentAttempt. Envoyé au développeur
 * SEUL (`services.payment_attempts_digest.email`), jamais à l'équipe
 * commerciale (contenu technique : session Stripe, erreurs API, webhook).
 *
 * Envoyé même sans aucune tentative dans les dernières 24h (contenu "RAS")
 * plutôt que de rester silencieux ce jour-là — un email quotidien
 * régulier confirme que la surveillance elle-même fonctionne encore.
 *
 * Lancée depuis le WebCron quotidien (voir App\Console\Commands\RunWebCron)
 * — pas de `Schedule::` en production, voir docblock de RunWebCron.
 */
class SendPaymentAttemptsDigest extends Command
{
    protected $signature = 'payments:send-attempts-digest';

    protected $description = 'Envoie au développeur un récapitulatif quotidien des tentatives de paiement Stripe (lancées, bloquées, réussies, annulées, rejetées par le webhook)';

    public function handle(): int
    {
        $email = config('services.payment_attempts_digest.email');

        if (! $email) {
            return self::SUCCESS;
        }

        $attempts = PaymentAttempt::query()
            ->where('created_at', '>=', now()->subDay())
            ->orderBy('created_at')
            ->get();

        try {
            Mail::to($email)->send(new PaymentAttemptsDigest($attempts));
        } catch (Throwable $e) {
            Log::error('Échec de l\'envoi du digest quotidien des tentatives de paiement', ['exception' => $e->getMessage()]);

            return self::SUCCESS; // Ne doit jamais faire échouer la chaîne webcron:run.
        }

        $this->info("Digest des tentatives de paiement envoyé ({$attempts->count()} entrée(s)).");

        return self::SUCCESS;
    }
}
