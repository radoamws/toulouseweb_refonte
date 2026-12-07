{{--
    Widget reCAPTCHA v2 "case à cocher" — à poser dans chaque formulaire
    public, juste avant le bouton de soumission (voir App\Rules\Recaptcha).
    Absent si non configuré (dev local sans clé, environnement de test/CI) :
    aucun widget affiché, et la validation serveur ne l'exige pas non plus
    dans ce cas (voir Recaptcha::rules()). Google pose lui-même le champ
    `g-recaptcha-response` une fois la case cochée, à partir de ce
    `data-sitekey` — rien d'autre à faire côté JS (script chargé une seule
    fois dans le layout, voir components/layouts/app.blade.php).
--}}
@if (config('services.recaptcha.site_key'))
    <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
@endif
