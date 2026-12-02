<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Réglages globaux du site — une seule ligne (singleton), voir migration
 * `create_site_settings_table` et `App\Filament\Pages\SiteSettings`.
 * Alimente le JSON-LD Organization et les meta OG par défaut
 * (components/layouts/app.blade.php) ainsi que le pied de page.
 */
class SiteSetting extends Model
{
    use ResolvesImageUrl;

    protected $fillable = [
        'site_name', 'tagline', 'description', 'logo', 'default_og_image',
        'email', 'phone', 'address',
        'facebook_url', 'instagram_url', 'twitter_url', 'linkedin_url', 'youtube_url',
        'google_analytics_id', 'google_site_verification',
    ];

    private const CACHE_KEY = 'site-settings.current';

    /**
     * Mise en cache (audit perf, 02/12/2026) : lue au moins 4 fois par page
     * (3x dans SeoResolverService + 1x dans app.blade.php) alors que cette
     * ligne unique ne change qu'au rythme d'une sauvegarde admin — voir
     * booted() ci-dessous pour l'invalidation.
     */
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Retourne (et crée si besoin) l'unique ligne de réglages, avec des valeurs par défaut cohérentes avec l'existant. */
    public static function current(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->firstOrCreate([], [
            'site_name' => 'ToulouseWeb',
            'description' => "Portail local de Toulouse et sa région : actualités, agenda, cinéma, annuaire, annonces.",
            // Vrai logo ToulouseWeb (confirmé identique octet pour octet à
            // celui servi par toulouseweb.com/_nuxt/img/logo.c085ee1.png le
            // 26/08/2026), commité en asset statique versionné — PAS via le
            // disque `public` habituel (storage/app/public/, ignoré par git,
            // réservé au contenu réellement uploadé en environnement réel) :
            // un logo de marque doit être présent dès un premier `git clone`,
            // pas dépendre d'un re-upload manuel. `ResolvesImageUrl` renvoie
            // ce chemin absolu tel quel (préfixe "/"), sans résolution disque.
            'logo' => '/branding/toulouseweb-logo.png',
        ]));
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => static::resolveImageUrl($this->logo));
    }

    protected function defaultOgImageUrl(): Attribute
    {
        return Attribute::get(fn () => static::resolveImageUrl($this->default_og_image));
    }

    /** Liens sociaux non vides, pour le JSON-LD Organization (`sameAs`) et l'affichage pied de page. */
    public function socialLinks(): array
    {
        return array_values(array_filter([
            $this->facebook_url,
            $this->instagram_url,
            $this->twitter_url,
            $this->linkedin_url,
            $this->youtube_url,
        ]));
    }
}
