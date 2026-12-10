<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
     * Purge du cache Cloudflare (demande client, voir
     * App\Services\Cache\CloudflareCachePurger et TECHNICAL_DOCUMENTATION.md
     * §17). `enabled` est une double sécurité en plus de zone_id/api_token
     * vides : les deux doivent être vrais pour qu'un appel HTTP sortant soit
     * tenté — jamais activé en local/dev/test (voir phpunit.xml).
     */
    'cloudflare' => [
        'enabled' => (bool) env('CLOUDFLARE_CACHE_PURGE_ENABLED', false),
        'zone_id' => env('CLOUDFLARE_ZONE_ID'),
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
    ],

    /*
     * Demande d'indexation automatique Google Search Console (demande
     * client, voir App\Services\Seo\GoogleIndexingService et
     * TECHNICAL_DOCUMENTATION.md §20). `enabled` : même double sécurité que
     * Cloudflare, jamais activé en local/dev/test (voir phpunit.xml).
     * `daily_quota` : l'API Indexing de Google impose 200 requêtes/jour par
     * défaut — configurable si un compte Cloud a obtenu un quota plus élevé.
     */
    'google_indexing' => [
        'enabled' => (bool) env('GOOGLE_INDEXING_ENABLED', false),
        'credentials_json_base64' => env('GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64'),
        'daily_quota' => (int) env('GOOGLE_INDEXING_DAILY_QUOTA', 200),
    ],

    /*
     * Déclenchement HTTP du "scheduler" (WebCron Infomaniak — l'hébergement
     * mutualisé ne permet pas de crontab serveur, voir
     * App\Console\Commands\RunWebCron et TECHNICAL_DOCUMENTATION.md §27).
     * Jeton long et aléatoire, seule protection de la route
     * `/webcron/{token}` — jamais deviné, jamais réutilisé ailleurs.
     */
    'webcron' => [
        'secret' => env('WEBCRON_SECRET'),
    ],

    /*
     * 2e WebCron, SÉPARÉ du précédent (brief roadmap "contenu", 16/10/2026 —
     * itinéraire avec correspondance) : `transport:import-tisseo-schedule`
     * est volontairement déclenché par une URL et un jeton différents, à un
     * horaire différent dans le manager Infomaniak — voir docblock de
     * App\Http\Controllers\WebCronTransportController (benchmark réel :
     * ~30s rien que pour l'insertion des horaires, risque de dépassement de
     * la limite d'exécution PHP-FPM si empilé dans la même requête que
     * RunWebCron).
     */
    'webcron_transport' => [
        'secret' => env('WEBCRON_TRANSPORT_SECRET'),
    ],

    /*
     * 3e WebCron, SÉPARÉ des deux précédents (demande client, 29/11/2026) :
     * `scrape:news` doit tourner plusieurs fois par jour (matin/midi/soir),
     * pas une fois comme le reste de `webcron:run` — voir docblock de
     * App\Http\Controllers\WebCronNewsController pour pourquoi ça ne peut
     * pas se faire simplement en augmentant la fréquence de `webcron:run`
     * tout entier.
     */
    'webcron_news' => [
        'secret' => env('WEBCRON_NEWS_SECRET'),
    ],

    /*
     * Destinataires des notifications internes (nouveau contenu à modérer
     * depuis un formulaire public — contact, annonce, événement, fiche
     * annuaire, actualité). Demande client, voir App\Support\AdminNotifier
     * et TECHNICAL_DOCUMENTATION.md §28. Une ou plusieurs adresses séparées
     * par des virgules dans ADMIN_NOTIFICATION_EMAILS ; vide = aucune
     * notification envoyée (pas d'erreur, juste un no-op silencieux).
     */
    'admin_notifications' => [
        'emails' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ADMIN_NOTIFICATION_EMAILS', ''))
        ))),
    ],

    /*
     * Destinataire du récapitulatif quotidien des tentatives de paiement
     * Stripe (demande client, 08/12/2026 : "je voudrais un log si le
     * paiement avait été bloqué ou pas") — voir App\Models\PaymentAttempt et
     * App\Console\Commands\SendPaymentAttemptsDigest. VOLONTAIREMENT séparé
     * de `admin_notifications` ci-dessus : contenu technique (session
     * Stripe, erreurs API, webhook) réservé au développeur, jamais à
     * Erick. Vide = aucun envoi (no-op silencieux, même convention que
     * ADMIN_NOTIFICATION_EMAILS).
     */
    'payment_attempts_digest' => [
        'email' => env('PAYMENT_ATTEMPTS_DIGEST_EMAIL'),
    ],

    /*
     * Destinataire du récapitulatif quotidien des 4 formulaires publics de
     * dépôt (demande client, 10/12/2026 : comprendre si les visiteurs
     * reculent devant le formulaire) — voir App\Models\PublishAttempt et
     * App\Console\Commands\SendPublishAttemptsDigest. Réservé au
     * développeur (même choix que `payment_attempts_digest` ci-dessus) :
     * données encore brutes, non interprétées pour l'équipe commerciale.
     * Vide = aucun envoi.
     */
    'publish_attempts_digest' => [
        'email' => env('PUBLISH_ATTEMPTS_DIGEST_EMAIL'),
    ],

    /*
     * reCAPTCHA v2 "case à cocher" (demande client, 19/09/2026 : "à mettre en
     * place [...] pour tous les formulaires dans le front") — voir
     * App\Rules\Recaptcha. En complément du honeypot déjà présent sur chaque
     * formulaire, pas en remplacement. Passé de v3 (invisible, score 0-1) à
     * v2 le 07/12/2026 : la clé v3 en production échouait systématiquement
     * côté navigateur (jeton jamais obtenu, cause exacte non confirmable sans
     * accès navigateur réel) ; une case à cocher classique est plus simple à
     * diagnostiquer pour un visiteur ou le client (widget visible qui échoue
     * clairement plutôt qu'un échec silencieux en arrière-plan). `secret_key`
     * vide (pas encore configuré en prod, ou environnement de test/CI) =
     * vérification désactivée SANS bloquer les visiteurs (fail-open), voir
     * docblock de la classe.
     */
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    /*
     * Newsletter (demande client, 12/09/2026, voir
     * App\Services\Newsletter\NewsletterSender et
     * TECHNICAL_DOCUMENTATION.md §36).
     *
     * ⚠️ `sending_enabled` = false par défaut, ET DOIT LE RESTER tant que le
     * client n'a pas donné son "GO" explicite : demande verbatim du client
     * le 12/09/2026 — "N'envoie pas à tout le monde mais à moi seulement
     * d'abord pour validation. Je donnerai le GO pour publier à tous les
     * contacts seulement après ma validation." Tant que ce flag est à
     * false, `NewsletterResource` bloque l'action "Envoyer à tous les
     * abonnés" (le bouton "Envoyer un test" reste toujours disponible,
     * lui, car il ne cible jamais que `test_recipients`). Ne PAS passer à
     * true sans confirmation explicite du client.
     */
    'newsletter' => [
        'sending_enabled' => (bool) env('NEWSLETTER_SENDING_ENABLED', false),
        'test_recipients' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('NEWSLETTER_TEST_RECIPIENTS', 'rado.rakotoarivelo@amws.space'))
        ))),
    ],

    /*
     * Alertes email de la recherche unifiée (chantier "optimisations" du
     * 26/11/2026, voir App\Console\Commands\SendSearchAlerts) — MÊME
     * coupe-circuit que `newsletter.sending_enabled` ci-dessus et pour la
     * même raison : un nouvel envoi automatique, à ne pas activer sans un
     * "GO" explicite du client. Tant que ce flag est à false, les alertes
     * qui auraient dû partir sont simplement sautées (pas de brouillon à
     * valider ici, contrairement au digest newsletter : il n'y a rien à
     * "approuver", juste à autoriser l'envoi).
     */
    'search_alerts' => [
        'sending_enabled' => (bool) env('SEARCH_ALERTS_SENDING_ENABLED', false),
    ],

    /*
     * API Brevo (voir config/mail.php, mailer 'brevo', et
     * App\Console\Commands\Newsletter\SyncBrevoBounces). Même clé que le
     * mailer, exposée ici séparément pour les appels API qui ne passent pas
     * par l'envoi de mail (statistiques de délivrabilité).
     */
    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
    ],

    /*
     * Paiement Stripe pour les fiches annuaire payantes (demande client,
     * 24/11/2026, voir App\Services\Payments\StripePaymentService et
     * TECHNICAL_DOCUMENTATION.md §83).
     *
     * ⚠️ `enabled` = false par défaut, ET DOIT LE RESTER tant que le client
     * n'a pas créé son compte Stripe et renseigné ses vraies clés (voir le
     * pas-à-pas dans TECHNICAL_DOCUMENTATION.md §83) — demande explicite du
     * client le 24/11/2026 : "met juste une option STRIPE=false pour ne pas
     * bloquer le paiement, le temps que le client crèera son compte. On
     * mettra juste à true quand le compte sera prêt." Tant que ce flag est à
     * false, le bouton de paiement affiche un message "paiement en ligne
     * bientôt disponible" à la place (voir ListingPaymentController) — la
     * fiche reste normalement soumise/validée comme avant, rien n'est
     * bloqué. Ne PAS passer à true sans confirmation explicite du client.
     */
    'stripe' => [
        'enabled' => (bool) env('STRIPE_PAYMENTS_ENABLED', false),
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'listing_price_cents' => (int) env('STRIPE_LISTING_PRICE_CENTS', 10000),
    ],

];
