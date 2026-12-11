<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Erreur technique — ToulouseWeb</title>
    {{--
        Volontairement SANS <x-layouts.app> ni composant Blade : cette page
        peut s'afficher précisément quand la base de données ou un service
        est en panne (audit UX, 11/12/2026). Le layout normal interroge
        SiteSetting/PartnerSite en base — y dépendre ferait échouer la page
        d'erreur elle-même dans le pire scénario (panne BDD), ramenant
        l'utilisateur à la page blanche générique de Laravel. Ici : HTML/CSS
        auto-suffisant, seule dépendance externe = l'image statique du logo
        (public/branding, servie directement par le serveur web).
    --}}
    <style>
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #fafafa; color: #1c1917; }
        .wrap { max-width: 42rem; margin: 0 auto; padding: 5rem 1.5rem; text-align: center; }
        img.logo { height: 2rem; margin-bottom: 2rem; }
        .code { font-size: 3rem; font-weight: 700; color: #CC0000; margin: 0; }
        h1 { font-size: 1.5rem; font-weight: 700; margin: 1rem 0 0.75rem; }
        p { color: #57534e; line-height: 1.6; }
        a.btn { display: inline-block; margin-top: 2rem; background: #CC0000; color: #fff; text-decoration: none; font-weight: 600; padding: 0.75rem 1.75rem; border-radius: 9999px; }
    </style>
</head>
<body>
    <div class="wrap">
        <img class="logo" src="/branding/toulouseweb-logo.png" alt="ToulouseWeb">
        <p class="code">Oups</p>
        <h1>Une erreur technique est survenue</h1>
        <p>
            Ce n'est pas vous, c'est nous : un incident temporaire empêche l'affichage de cette page. Notre équipe en
            est automatiquement informée. Réessayez dans quelques instants.
        </p>
        <a class="btn" href="/">Retour à l'accueil</a>
    </div>
</body>
</html>
