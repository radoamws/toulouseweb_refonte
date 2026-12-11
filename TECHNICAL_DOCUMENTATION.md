# ToulouseWeb — Documentation technique

> Document vivant : à mettre à jour à chaque modification importante du code ou de l'architecture.
> Dernière mise à jour : 2026-08-25 — **Phases 1, 2, 5, 6, 8 terminées ; Phase 3 (design system + layout), Phase 4 (admin) et Phase 7 (agenda, scraper des 12 sources réelles de la liste de cron de production) bien avancées ; premières briques de la Phase 10 (homepage) livrées.**

---

## 0. État du projet

| Phase | Statut |
|---|---|
| 1. Audit complet de l'ancien site et de la base | ✅ Terminé (§1-6) |
| 2. Architecture technique et base de données | ✅ Terminé (§7-11) |
| 3. Design system & layout | ✅ Palette/typographies/composants Blade de base livrés (§13), et toutes les pages de contenu (annuaire/agenda/cinéma/actualités/annonces/homepage) construites dessus — voir phases 6-10 |
| 4. Administration | 🟡 21 ressources Filament créées et testées (dont gestion utilisateurs/rôles) + relation manager Séances (Phase 8) + page Paramètres du site (dont SEO/Analytics globaux) + dashboard stats de clics (§13) |
| 5. Migration des données | ✅ Terminé — 11 commandes `migrate:*` exécutées avec succès contre `toulouseweb_old` réelle (§13, dont `migrate:partner-sites` ajoutée le 2026-08-24 — table oubliée à l'audit initial) + 7 commandes `images:*` ayant réimporté l'écrasante majorité des visuels de contenu retrouvés sous `old/backEnd/public/` (33 000+ fichiers, voir §13) |
| 6. Annuaire | 🟡 Pages publiques (index par catégorie + recherche texte + **filtre par ville**, fiche détail) livrées et vérifiées avec les vraies données, désormais avec photo principale + galerie réelles + dépôt public de fiche (modération stricte, tier toujours gratuit) — voir §13 ; recherche géographique par RAYON (lat/lng) hors scope — la base legacy n'a jamais stocké de coordonnées, nécessiterait un service de géocodage externe |
| 7. Agenda / événements / théâtre | 🟡 Pages publiques (index + filtre catégorie dont "theatre", fiche détail, calendrier visuel) livrées ; **proposition d'événement par le public livrée** (`/agenda/proposer`, modération stricte identique aux annonces/annuaire) ; scraper agenda **construit pour les 12 sources réelles de la liste de cron de production** (reconstruites à partir du vrai code legacy fourni par le client), vérifié en direct — 10/12 pleinement fonctionnelles, 2 avec limite connue documentée (sites source refondus depuis le legacy) — voir §13 |
| 8. Cinéma | 🟡 Pages publiques + scraper AlloCiné réécrit (`scrape:cinema`, une source par salle — 25/28 — fiches film + salle + horaires précis, planifié quotidien) + relation manager Séances (saisie manuelle en complément) ; **scraper vérifié en direct le 25/08/2026** contre les 25 vraies sources (accès réseau désormais disponible depuis ce sandbox) : 25/25 exécutions réussies, 397 séances trouvées, voir §13 |
| 9. Annonces | 🟡 Pages publiques + dépôt avec workflow de modération strict (jamais de publication automatique, honeypot anti-spam) livrés et testés (§13) |
| 10. Homepage | 🟡 Fonctionnelle et vérifiée avec les vraies données migrées (slider, actus, agenda, cinéma, annuaire, annonces désormais dépôt-able) |
| Contact (brief §11, hors numérotation de phase) | ✅ Page refaite, formulaire sécurisé (honeypot + throttle), stockage dans `contact_messages` déjà administrable |
| 11. SEO/GEO, URLs, redirections | 🟡 Redirections 301 opérationnelles sur les 6 710 entrées migrées (annuaire/cinéma/actualités/catégories), sitemap.xml généré (4 036 URLs), robots.txt ; canonical/OG/Twitter/JSON-LD déjà posés depuis les phases précédentes ; **maillage interne** sur toutes les pages de détail, **gestion des contenus expirés** (`content:mark-expired`), **`/llms.txt`** pour l'optimisation GEO/AI Search |
| 12. Performance & sécurité | 🟡 Sécurité : en-têtes de sécurité globaux, limites d'upload Filament, cookies de session sécurisés en prod, tests dédiés. Performance : audit des requêtes réelles, 2 index manquants identifiés et ajoutés (`listings.city`, `click_events.created_at` — la table de 2,78M lignes tournait en full scan sur 3 requêtes du dashboard admin à CHAQUE chargement) — voir §13 |
| 13. Tests complets | 🟡 138 tests / 376 assertions (feature + unit), couvrant modération/sécurité/scraping/migration/SEO sur tous les modules livrés — pas de campagne de charge/perf dédiée |
| 14. Préparation au déploiement | 🔜 Non démarrée |

Le dossier `old/` contient l'ancien site (backend Laravel 7 + frontend Nuxt 2), conservé en lecture seule pour référence. La base `toulouseweb_old` contient les données de production, non migrées. La base `toulouseweb` porte désormais le **schéma cible complet** (§9) et un compte admin. Voir §13 pour le détail de ce qui est réellement codé à date, §14 pour la procédure de déploiement.

---

## 1. Stack de l'ancien site (audité, en lecture seule)

- **Backend** : `old/backEnd` — Laravel 7, PHP ^7.2.5. Utilisé en pur mode API (`routes/api.php`, 256 lignes). Aucun Eloquent Model (sauf `Mailer.php` inutilisé comme tel) : tout passe par `DB::table()`/`DB::raw()`.
- **Frontend** : `old/client-app` — Nuxt 2.15.7 (Vue 2), SSR via `server/index.js` (Express) + PM2, génération statique (`nuxt generate`) pour la prod, `bootstrap-vue`, TinyMCE, vue-gtag.
- **Base de données** : MariaDB 10.4, base `toulouseweb_old`, ~80 tables, mélange InnoDB/utf8mb4 (code récent) et MyISAM/latin1 (code ancien, pré-Laravel).
- **Admin** : SPA Nuxt (`client-app/pages/admin/*.vue`), une page par entité, pas de composant CRUD réutilisable (dupliqué à la main partout).
- **Hébergement observé** : `old/htaccess_admin` référence un chemin `public_html/toulouseweb` (hébergement mutualisé probable), `old/backup/.env.*` montre des environnements `development/preprod/production`.

## 2. Cartographie fonctionnelle de l'ancien site

### 2.1 Modules décrits dans le brief

| Module | Contrôleur(s) | Tables principales | État |
|---|---|---|---|
| Annuaire (fiches pro) | CategoryController, ArticleController, IconeController | `t_category`, `t_article`, `t_art_categ`, `t_carousel`, `t_encadre_icone`, `t_icone` | Fonctionnel, bien pensé (3 niveaux de catégories), mais dupliqué (Category/Article) et injectable |
| Agenda / Événements (dont Théâtre = catégorie) | AgendaController | `t_agendas`, `t_agenda_categories`, `t_agenda_cat`, `t_areas` | Fonctionnel mais FK `id_area` mal déclarée (pointe sur elle-même), imports par cron externe |
| Cinéma | CinemaController | `t_cine`, `t_cine_film`, `t_cine_projection`, `t_cine_proj_heures`, `t_cine_proj_types`, `t_cine_type_projection`, `t_cine_lang`, `t_cine_comment` | Modèle de données correct ; **scraping actuellement cassé** (INSERT commenté) |
| Annonces | AnnonceController | `t_annonce`, `t_annonce_category`, `t_annonce_categ` | Quasi jamais utilisé en prod (3 lignes de test) ; frontend actuel = iframe vers un WordPress externe (`annonces.toulouseweb.com`), pas un vrai module Nuxt |
| Restaurants | Sous-catégorie de l'annuaire | `t_article.categ_resto` + `t_category` | Spécificités : champ `categ_resto`, colonnes réservation/click&collect (`lien_resto1..4`, `lien_clickcollect`) rarement remplies mais à conserver |
| Contact | ContactController | `t_contacts` (legacy, obsolète), `t_contact_us` (actif), `t_contact_sites` | Email de notification actuellement désactivé (commenté) |
| SEO (title/description/canonical par entité) | SharedController, EntetesController | `t_seo_entity`, `t_seo_groupe`, `t_entete` (`toulou_entete` = doublon obsolète) | Bon principe (groupe/entité), fallback par pré-remplissage en masse (pas de vrai fallback dynamique) |
| Sitemap | SiteMapController | `t_sitemap`, `gsc_suppression`, `t_sc_all_urls` | Généré à la volée sans cache à chaque requête ; filtre de statut incohérent selon les entités |
| Statistiques de clics | StatController | `t_stat_counter` (2,78M lignes), `t_stat_entites` | **Déjà existant et actif depuis 2021** — voir §2.3 |
| Sliders (homepage) | SharedController | `t_sliders`, `t_slider_place`, `t_slider_page` | Fonctionnel, à conserver |
| Administration | BOController (générique), + contrôleurs dédiés | toutes tables `t_*` | CRUD générique dangereux, voir §4 |

### 2.2 Module non mentionné dans le brief : « Rencontres / Toulousains »

Un site de rencontres amoureuses complet, actif depuis 2004, greffé sous la même API :

- **Profils** (`t_toulousains`, 700 lignes) : pseudo, email, mot de passe (SHA1 non salé), sexe, résidence, année de naissance, bio, préférences, alertes sorties, statut actif/inactif.
- **Messagerie privée** (`t_courriers`, 3 053 lignes, depuis 2004) via `MessagesController`.
- **Notation d'attractivité "côte d'amour"** (`t_cote_d_amour`) et favoris (`t_favoris`) via `CoteController`.
- **Sorties IRL** (`t_sorties`/`t_type_sorties`/`t_alert_sorties`) via `SortiesController` — modèle prêt mais quasiment jamais utilisé en prod (0 vraie ligne).
- **Statuts éphémères type réseau social** (`t_humeurs`) via `HummeursController` — jamais adopté (1 ligne de test).
- **Soirées + albums photo** (`t_soires`/`t_soiree_images`) via `SoireesController` — jamais adopté.
- **Sondages** (`t_sondages`) via `SondageController` — figé, 2 lignes.
- Admin dédiée côté Nuxt : `pages/admin/rencontre.vue`, `pages/admin/forum.vue`.

**Risques majeurs** : mots de passe SHA1 non salés, token de validation de compte = `base64_encode($email)` (trivialement forgeable), `my_profile/{id}` renvoie `SELECT *` (fuite du hash + IP), aucune route protégée par middleware, données personnelles sensibles (bio intime, IP, emails) sans mention RGPD. **Décision produit nécessaire avant la Phase 2** — voir §7.

### 2.3 Système de statistiques de clics existant (base du futur tableau de bord demandé)

Mécanisme déjà en place et à faire évoluer plutôt qu'à recréer de zéro :

```
t_stat_entites (dictionnaire) : id | name | table_name
t_stat_counter (2 779 087 lignes, alimentée en continu depuis 2021-03-23) :
  id | id_stat_entite | id_sous_categ | id_entite | date
```
- Polymorphisme simple : `id_stat_entite` identifie le type d'objet cliqué, `id_entite` son id réel.
- Types réellement utilisés en prod : rubrique/catégorie (2,05M clics), encadré/fiche annuaire (213k), agenda (176k), accueil (175k), news (160k), sliders (6,6k).
- Types déclarés mais jamais utilisés : annonces, cinéma, forum, contact — et 2 des `table_name` déclarés (`t_menu`, `t_annonces`, `t_contact`) ne correspondent à aucune table réelle.
- **Limite actuelle** : pas d'IP, pas de referrer, pas de user-agent, pas de session — un simple compteur d'événements.
- **Demande explicite du client** : « chaque clic peu importe où doit être ajouté dans cette statistique (clic bannière, catégorie, encadrés, ciné, film, ...) » → le nouveau modèle doit être un **event tracking générique** (`entity_type`, `entity_id`, `context` optionnel, `clicked_at`, + IP/hash, referrer, user-agent, session) exposé par un seul endpoint `POST /api/track-click`, appelable depuis n'importe quel composant frontend, avec dashboard de synthèse par type/période dans l'admin.

## 3. Base de données `toulouseweb_old` — audit complet

Rapport complet disponible dans l'historique d'audit (agent DB) — résumé actionnable ici.

### 3.1 Qualité générale des données

- **Deux générations de schéma coexistent** : tables InnoDB/utf8mb4 (récentes) et MyISAM/latin1 (héritées d'avant Laravel).
- **Mojibake** : caractères mal encodés y compris dans des tables utf8mb4 (`t_article.adresse`, `sous_titre`...) → nécessite un nettoyage colonne par colonne, pas une simple conversion de charset globale.
- **FK logiques cassées** : `t_agendas.id_area` référence `t_agendas(id)` au lieu de `t_areas(id)` ; `t_sorties.id_type` référence `t_toulousains(id)` au lieu de `t_type_sorties(id)`.
- **Données orphelines** : 426 lignes `t_agendas` avec `id_area` orphelin, 1 801 lignes `t_art_categ` avec `id_article` orphelin, 27 lignes `t_carousel` orphelines.
- **Dates invalides** : `0000-00-00 00:00:00`, `0001-01-01`, `date_created=2147483647` (bug `INT_MAX`).
- **Statuts non normalisés** : chaque table réinvente son propre système (`tinyint` 0/1/2, `char(1)` T/F/D/S...).
- **Doublons de tables à trancher** : `toulou_entete` (obsolète) vs `t_entete` (actuel) ; `annuaire` (ancien annuaire de liens web 2008, obsolète) vs `t_article`/`t_category` (actuel) ; `t_favoris` (actif) vs `t_toulousains_favoris` (mort) ; `t_contacts` (obsolète, 2001-2014) vs `t_contact_us` (actif) ; `t_user` (obsolète, MD5) vs `users` (déjà prêt, structure Laravel standard, vide).

### 3.2 Tables à NE PAS migrer (obsolètes/mortes — ~1,3M lignes à exclure)

`t_cine_proj_heures_bkp`, `t_cine_proj_types_bkp`, `t_cine_projection_bkp` (snapshots historiques, plages d'ID disjointes des tables actives), `t_sitemap_tmp`, `t_sitemap_tmp_manual`, `t_sitemap_test`, `t_sitemap_inc`, `t_historique_indexation`, `toulou_entete`, `annuaire`, `t_contacts`, `email_validation`, `t_sondages`, `t_toulousains_favoris`, `t_humeurs`, `t_soires`, `t_soiree_images`, `t_sorties`, `t_sortie_interssant`, `t_scrapping_tmp`, `t_scrapping_ba`, `t_user`, `t_article_prod`, `t_annonce*` (3 lignes de test).

### 3.3 Domaines bien modélisés (migration directe possible après nettoyage)

Cinéma (`t_cine*`), sliders (`t_sliders`/`t_slider_place`/`t_slider_page`), icônes (`t_icone`/`t_encadre_icone`), SEO (`t_seo_entity`/`t_seo_groupe`), sitemap/indexation (`t_sitemap`/`gsc_suppression`).

### 3.4 Risques RGPD

`t_toulousains` (photos, préférences intimes, IP), `t_courriers` (messagerie privée, IP), `t_nbconnections`/`t_nb_visites` (IP), `t_contact_us` (coordonnées). Politique de rétention/anonymisation à définir avant migration, en particulier pour les comptes très anciens (2004) probablement abandonnés.

## 4. Sécurité — constats de l'audit backend (à corriger intégralement dans la refonte)

Classés par gravité :

1. **Injection SQL systémique** : quasiment tous les contrôleurs concatènent des paramètres de route directement dans du SQL brut (`CategoryController`, `ArticleController`, `AgendaController`, `AnnonceController`, `CinemaController`, `NewsController`, `SharedController::login`, `BOController::getStruct`, `StatController`, tout le module Rencontres).
2. **`BOController` = CRUD générique sans whitelist ni auth** sur `{table}` : lecture/écriture/suppression possible sur n'importe quelle table `t_*` de la base, combiné à l'injection SQL. Risque n°1 de tout le projet legacy.
3. **Aucune authentification API réelle** : pas de middleware `auth` sur les routes d'écriture, sessions PHP natives (`session_start()`) non revérifiées par les contrôleurs métier, tokens non signés (`uniqid()`, `base64_encode($email)`).
4. **Mots de passe faibles** : MD5 non salé (admin `t_user`), SHA1 non salé (`t_toulousains`).
5. **Path traversal potentiel** : `SharedController::uploadFile` (nom de fichier non sanitizé) et `SharedController::getContent` (paramètre `path` non validé, lecture arbitraire de fichier possible).
6. **Scripts de migration one-shot exposés en GET permanent, non idempotents** : `article/import`, `article/importgratuit`, `agenda/import`, `cote/import`, `rencontre/import`, `BOController::script`, `StatController::setDefaulsStat` (génère de FAUSSES statistiques aléatoires si rejoué — à ne surtout pas exécuter).
7. **CORS** : `Access-Control-Allow-Origin: *` sur toute l'API + headers dupliqués en dur.

## 5. SEO — état actuel (à reconstruire presque entièrement)

- **Pas de balise canonical**, pas d'Open Graph, pas de Twitter Card sur aucune page.
- **Pas de `@nuxtjs/sitemap`** actif côté frontend ; le générateur backend (`SiteMapController@generate`) tourne sans cache à chaque appel et applique des filtres de statut incohérents selon les entités.
- **`server/301.json` ne contient que 5 redirections** — ce n'est pas une table de correspondance ancien→nouveau site exploitable ; l'essentiel de la logique est un middleware Express (`server/redirects.js`) qui gère : normalisation trailing-slash, nettoyage de `?id=` (avec perte du paramètre), canonicalisation de domaine, et un seul pattern spécifique (`agenda.php3?genre=xxx`) résiduel d'une migration antérieure PHP3→Nuxt.
- **Conséquence pour la refonte** : il n'existe pas de mapping ancien/nouveau exhaustif à réutiliser. La stratégie de préservation SEO devra s'appuyer sur l'historique Google Search Console (`t_sc_all_urls`, `gsc_suppression`), les logs serveur si disponibles, et la structure d'URL actuelle du site en production (à crawler/analyser en Phase 2).
- **Système SEO admin existant** (`t_seo_entity`/`t_seo_groupe`) bon socle conceptuel à reprendre avec un vrai fallback dynamique (valeur perso → sinon génération automatique), au lieu du pré-remplissage en masse actuel.
- **Double tracking Analytics legacy** : Universal Analytics (`UA-...`, obsolète/désactivé par Google) + GA4 en parallèle — à nettoyer.
- **Cache Nuxt agressif mal réglé** (TTL ≈ 416 jours) côté ancien serveur — anti-pattern à ne pas reproduire.

## 6. Frontend — navigation, URLs et administration actuelles

- **Navigation réelle** (codée en dur dans `Header.vue`, pas dans `constants/menu.js` qui est un résidu de template inutilisé) : Accueil · Annuaire · Agenda · Annonces · Cinéma · Enfants · Sports · Mariages · Restaurants · Spectacles · La Nuit · Bons Plans · Forum (Rencontres) · Contact. Enfants/Sports/Mariages/Restaurants/Spectacles/La Nuit = vues filtrées de l'annuaire (routes courtes déclarées dans `nuxt.config.js`).
- **Patterns d'URL** : annuaire `/annuaire/:cat?/:scat1?/:scat2?` puis fiche `/fiche/:p1..p6?` (profondeur variable) ; news `/news/:slug` ; cinéma `/film/:slug`, `/cinema/salle/:slug` ; agenda `/agenda/:slug?` avec query `date`/`search`/`genre` ; annonces `/annonces/*` = **iframe vers un WordPress externe** (`annonces.toulouseweb.com`), pas un module natif.
- **Recherche/pagination non unifiées** : scroll infini sur les news, navigation jour/jour + calendrier sur l'agenda, arborescence + recherche plein texte côté client sans pagination serveur sur l'annuaire, aucune pagination publique sur le cinéma.
- **Admin actuelle** : une page Nuxt par entité (`pages/admin/*.vue`), code dupliqué (table + formulaire conditionnel réimplémentés à chaque fois), pas de composant CRUD réutilisable, auth vérifiée à la main dans chaque `mounted()` (pas de middleware Nuxt, pas de protection SSR).
- **Design system** : inexistant. CSS SCSS daté (Verdana 11px, couleurs en dur, balises `<font>`), résidus d'un template dashboard acheté ("Multiply") jamais nettoyés. À refaire intégralement.
- **Fonctionnalités additionnelles à ne pas perdre** : bons plans avec coupons imprimables (popup), proposition d'événement par le public (`agenda_add.vue`), proposition de lieu par le public (`area_add.vue`), page vitrine "Création de sites" (`t_creation_site`/`t_realisation_site`), réseau de portails partenaires (aeromorning.com, toulouse-enfant.com, etc.).

## 7. Décisions d'architecture actées (2026-08-23)

| Décision | Choix retenu |
|---|---|
| Stack technique | **Laravel (dernière version stable) monolithe**, rendu serveur Blade + Alpine.js + Tailwind CSS pour le site public, **Filament** (v3, sur Livewire) pour l'administration |
| Module Rencontres/Toulousains | **Archivé** — export RGPD en lecture seule des données existantes, fonctionnalité non reconstruite dans la refonte, aucune route/table active dans le nouveau schéma |
| Hébergement production | **Mutualisé/cPanel**, pas de process Node permanent, pas de Redis supposé disponible |

Conséquences directes sur l'architecture :
- Pas d'API séparée à maintenir/sécuriser en plus du frontend (élimine la classe de risques IDOR/CORS constatée sur l'ancienne API publique) — les pages publiques et les formulaires (contact, dépôt d'annonce, proposition d'événement) sont des routes Laravel classiques avec CSRF natif.
- Filament fournit nativement : authentification admin sécurisée, gestion des rôles/permissions (via `spatie/laravel-permission`), CRUD généré par "Resource" (remplace `BOController` par des classes PHP typées et validées, plus jamais de table arbitraire exposée), formulaires avec validation, upload de médias.
- Queue = driver `database` (pas de worker permanent requis) : les tâches asynchrones (envoi d'email, traitement d'image) sont traitées via `php artisan queue:work --stop-when-empty` déclenché à chaque minute par le scheduler cPanel — pattern standard en hébergement mutualisé.
- Cache = driver `database` ou `file`. Sessions = driver `database`.
- Recherche = index `FULLTEXT` MySQL/MariaDB natifs (pas de dépendance externe type Meilisearch/Algolia, cohérent avec l'hébergement mutualisé ; réévaluable si migration vers VPS plus tard).
- Un seul point d'entrée cron : `* * * * * php /home/.../artisan schedule:run >> /dev/null 2>&1`, toute la planification (scraping, sitemap, purge, queue) est ensuite définie dans `app/Console/Kernel.php` — voir §13.

## 8. Architecture cible — structure du projet

```
app/
  Models/                 Eloquent (Listing, Category, Event, EventCategory, Cinema, Movie, Screening,
                           Classified, News, Slider, ContactMessage, Redirect, ClickEvent, SeoMeta, ...)
  Filament/
    Resources/            1 classe par entité admin (ListingResource, EventResource, CinemaResource, ...)
    Widgets/              Widgets tableau de bord (stats de clics, dernières annonces à modérer, ...)
  Http/
    Controllers/          Contrôleurs publics, un par domaine (HomeController, ListingController,
                           EventController, CinemaController, ClassifiedController, NewsController,
                           ContactController, ClickTrackingController, SitemapController)
    Middleware/           TrackClickMiddleware (option), RedirectLegacyUrls, ...
  Services/
    Seo/                  SeoResolverService (fallback perso → généré), StructuredDataBuilder (Schema.org)
    Scraping/             EventScraperService, CinemaScraperService (+ un "driver" par source)
    Stats/                ClickTrackingService
    Media/                ImageProcessingService (redimensionnement, WebP, thumbnails via spatie/laravel-medialibrary)
  Console/Commands/       scrape:events, scrape:cinema, sitemap:generate, seo:apply-defaults,
                           classifieds:expire, events:archive-past, redirects:audit
resources/views/
  components/             Design system (card, badge, button, form-*, pagination, breadcrumb, ...)
  layouts/                app.blade.php (public), admin délégué à Filament
  <domaine>/              une vue par type de page (annuaire, agenda, cinema, actualites, annonces, contact)
routes/web.php            groupé par domaine, toutes les routes publiques (pas de routes/api.php séparées)
database/migrations/      schéma cible (voir §9), une migration par table, contraintes FK strictes
database/seeders/         catégories de base, rôles/permissions, données de démo
storage/logs/migration/   logs de la migration legacy → cible (un fichier par domaine, voir §11)
```

Design system : tokens Tailwind (couleurs, typographie, espacements) centralisés dans `tailwind.config.js`, composants Blade réutilisables dans `resources/views/components` (card fiche, card événement, badge statut, bouton, formulaire, breadcrumb, pagination, état vide/chargement) — un seul langage visuel pour tout le site, cohérent avec le §19 du brief.

## 9. Schéma de base de données cible (proposition)

Principes transversaux : clés primaires `id` auto-incrémentées, `legacy_id` (nullable, indexé) sur chaque table migrée pour tracer l'origine et permettre une migration idempotente, `slug` unique par table avec `spatie/laravel-sluggable`, statuts en `enum`/colonne dédiée (jamais de `char(1)` façon T/F/D), soft-deletes (`deleted_at`) sur les entités éditoriales, timestamps partout, médias gérés par `spatie/laravel-medialibrary` (table `media` unique, conversions automatiques thumbnail/WebP) plutôt qu'une colonne image par table.

**Annuaire**
- `categories` — `id, parent_id, type(annuaire), name, slug, level(0-2), icon, description, order, is_active, legacy_id`
- `listings` — `id, title, slug, tier(free|paid), status(draft|pending|published|rejected|archived), description, short_description, address, city, postal_code, lat, lng, phone, email, website, opening_hours(json), social_links(json), reservation_url, click_collect_url, cuisine_type(nullable, spécifique restaurants), published_at, legacy_id`
- `listing_category` (pivot m2m listings↔categories)
- `amenities`, `listing_amenity` (pivot — remplace `t_icone`/`t_encadre_icone`)

**Agenda / Événements**
- `areas` — `id, name, address, city, postal_code, lat, lng, phone, website, legacy_id`
- `event_categories` — `id, name, slug (dont 'theatre'), color, icon, order, legacy_id`
- `events` — `id, area_id(FK→areas, corrige le bug legacy), title, slug, subtitle, description, image, price, start_date, end_date, schedule(json), booking_url, status(draft|pending|published|expired|cancelled), source(manual|scraped|user_submitted), external_ref(nullable, dédup scraper), legacy_id`
- `event_category` (pivot m2m)

**Cinéma**
- `cinemas` (salles), `movies`, `screenings`(FK cinema_id, movie_id), `screening_times`, `screening_types` + pivot, `languages`, `movie_comments` — reprise directe du modèle legacy (bien conçu), assaini (FK strictes, dédup par `external_ref` = identifiant AlloCiné)

**Annonces**
- `classified_categories` (arbre auto-référencé, extensible librement)
- `classifieds` — `id, category_id, user_id(nullable), title, slug, description, price, location, contact_phone, contact_email, status(pending|published|rejected|expired|archived), is_featured, expires_at, moderated_by, moderated_at, rejection_reason`

**Actualités**
- `news_categories`, `news` — `id, category_id, title, slug, excerpt, body, status(draft|pending|published|archived), published_at, author_id`

**Homepage / Sliders**
- `sliders` — `id, title, image, link_url, client_name, order, delay_ms, starts_at, ends_at, is_active, legacy_id`
- `slider_placements` (pivot slider↔page, remplace `t_slider_place`/`t_slider_page`)

**Contact**
- `contact_messages` (remplace `t_contact_us`), `partner_sites`

**SEO / Redirections**
- `seo_meta` — polymorphe (`seoable_type`, `seoable_id`) : `title, description, canonical_url, robots, og_image, structured_data(json)` — fallback géré en code (perso si renseigné, sinon génération automatique par `SeoResolverService`), jamais de pré-remplissage en masse comme l'ancien système
- `redirects` — `id, from_path(unique, indexé), to_path, status_code(301|302), hits_count, is_active` — administrable, alimenté par la migration (voir §11) et par un formulaire admin Filament

**Statistiques de clics (remplace `t_stat_counter`/`t_stat_entites`)**
- `click_events` — `id, entity_type, entity_id, context(nullable), url, referrer, user_agent, ip_hash, session_hash, created_at`, index composite `(entity_type, entity_id, created_at)`. Un seul endpoint `POST /track-click` appelable depuis n'importe quel composant Blade (bannière, carte catégorie, encadré, fiche film...) via un petit helper JS (`data-track="listing:123:card"`), + tracking automatique côté serveur sur les redirections sortantes (clics "site web"/"réserver"). Dashboard Filament : widgets par type d'entité et par période, réutilisant la logique de `StatController` legacy (résumés jour/mois/année) en Eloquent.

**Scraping**
- `scraper_sources` (remplace `t_agenda_scrapping`) — `id, name, type(agenda|cinema), driver_class, config(json), is_active, last_run_at, last_status`
- `scraper_runs` — `id, source_id, started_at, finished_at, status(success|partial|failed), items_found, items_created, items_updated, items_skipped, error_message` — logs exploitables depuis l'admin (§21 du brief)

**Administration / auth**
- `users` (déjà présent dans le schéma neuf, structure Laravel standard) + tables `roles`/`permissions` (`spatie/laravel-permission`)

## 10. Plan de migration `toulouseweb_old` → `toulouseweb`

**Principe** : jamais de `mysqldump | mysql` brut (schéma cible différent). Une connexion secondaire Laravel `legacy` (lecture seule) vers `toulouseweb_old`, une commande Artisan idempotente par domaine, exécutable indépendamment et rejouable sans dupliquer (upsert par `legacy_id`).

**Ordre d'exécution** (respecte les dépendances FK) :
1. `migrate:reference-data` — catégories annuaire, catégories agenda, catégories annonces, catégories news, aires/lieux (`t_areas`), langues/types de projection cinéma
2. `migrate:listings` — `t_article`+`t_art_categ`+`t_category` → `listings`/`categories`/`listing_category`, `t_carousel`/`t_icone`/`t_encadre_icone` → médias/`amenities`
3. `migrate:events` — `t_agendas`+`t_agenda_cat`+`t_agenda_categories` → `events`/`event_categories`/`event_category`, correction de la FK `id_area` au passage
4. `migrate:cinema` — `t_cine*`, `t_cine_film`, `t_cine_projection`(+heures/+types, fenêtre de dates valides uniquement, jamais les tables `_bkp`)
5. `migrate:news` — `t_news`+`t_news_cat` → `news`/`news_categories`, statuts `D/F/S/T` → enum propre
6. `migrate:sliders` — `t_sliders`+`t_slider_place`+`t_slider_page`
7. `migrate:contacts` — `t_contact_us` (actif) uniquement ; `t_contacts`/`annuaire` archivés en export CSV hors base, non migrés
8. `migrate:seo` — `t_seo_entity`/`t_seo_groupe`/`t_entete` → `seo_meta` polymorphe (résolution du type d'entité cible par groupe)
9. `migrate:redirects` — construction de `redirects` à partir de `t_sitemap`/`t_sc_all_urls`/`gsc_suppression` et des patterns d'URL legacy identifiés (annuaire, fiches, agenda pré-Nuxt) vers les nouvelles URLs générées à l'étape 2-3
10. `migrate:classifieds` — `t_annonce`+`t_annonce_categ` → `classifieds` (ajouté le 06/09/2026, voir §22 — absente du plan initial, volume réel de seulement 3 lignes)
11. `migrate:click-stats` — **délibérément PAS exécutée en production** depuis la demande client du 05/09/2026 : les statistiques du dashboard doivent repartir de zéro depuis cette refonte, pas continuer l'historique legacy (voir §21, `stats:reset`). Commande conservée dans le code pour un environnement de démo/dev qui voudrait un historique réaliste, mais volontairement omise de la séquence de cutover prod.

**Chaque commande** : lecture chunked (`DB::connection('legacy')->table(...)->orderBy('id')->chunk(500, ...)`), nettoyage (encodage mojibake, dates invalides → `null`, lignes orphelines → loggées et ignorées, jamais insérées), transformation (mapping de champs, normalisation des statuts), écriture idempotente (`updateOrCreate(['legacy_id' => ...], [...])`), log détaillé dans `storage/logs/migration/<domaine>.log` (nombre traité/créé/mis à jour/ignoré + raison).

**Post-migration** : script de vérification d'intégrité (comparaison des volumes attendus vs migrés par domaine, contrôle des FK, échantillon de contrôle manuel sur 20 fiches/événements/films).

**RGPD** : le module Rencontres n'est pas migré vers le nouveau schéma applicatif — un export CSV/SQL des tables concernées (`t_toulousains`, `t_courriers`, `t_favoris`, `t_cote_d_amour`) est réalisé à la demande pour archivage hors ligne, hors de toute base connectée à l'application.

## 11. Cron / commandes

Un seul cron serveur, à configurer en production : `* * * * * php artisan schedule:run`. Toutes les tâches sont déclarées dans `routes/console.php` (Laravel 12 — pas de `Console/Kernel.php`) :

| Commande | Rôle | Fréquence | Statut |
|---|---|---|---|
| `queue:work --stop-when-empty` | Traite la file (emails, images) | Chaque minute | ✅ Implémenté |
| `sitemap:generate` | Régénère `sitemap.xml` en fichier statique caché | Quotidien | ✅ Implémenté (§13) |
| `scrape:cinema` | Fiches film + association salle depuis les sources actives (`scraper_sources`, type `cinema`) | Quotidien à 5h | ✅ Implémenté (§13 — voir détail ci-dessous) |
| `scrape:events` | Scraping agenda (sources dans `scraper_sources`, type `agenda`) | Quotidien à 5h30 | ✅ Implémenté pour 12 salles (liste cron de production réelle), 10/12 pleinement fonctionnelles (§13 — voir détail, réaudité §17) |
| `content:mark-expired` | Statut `expired` sur événements ET annonces passés (fusionne `events:archive-past`/`classifieds:expire`, jamais écrites séparément) | Quotidien à 4h30 | ✅ Implémenté (voir `MarkExpiredContent`) |
| `redirects:audit` | Repère les 404 fréquentes sans redirection associée | Hebdomadaire | ✅ Implémenté (§13 — voir détail ci-dessous) |

**Commandes de récupération ponctuelle (pas de cron, à rejouer manuellement contre une source de données)** : `migrate:partner-sites` et les 7 commandes `images:{movies,news,listings,amenities,partner-sites,events,sliders}` — voir "Import des images" en §13 pour le détail, les volumes réels et la justification de ne pas committer les fichiers importés dans git.

### `scrape:cinema` — détail (brief §7/§9/§21)

**⚠️ Correction d'audit (2026-08-24)** : la première version de cette section décrivait un scraper `PatheGaumontDriver` réécrivant `CinemaController::autoUpdateCinema`. Le client a signalé que ce n'était pas le mécanisme réel, et vérification faite dans `old/backEnd/routes/api.php` : **`autoUpdateCinema` n'est référencée par aucune route** — c'est du code mort, jamais appelé par un cron en production. Le vrai mécanisme (confirmé par le client : cron `wget .../api/autoUpdateCinemaAllocine/{id}` par salle, `{id}` = `t_cine.id`, et par la lecture complète du contrôleur) scrape l'**API JSON interne d'AlloCiné**, salle par salle. `PatheGaumontDriver` a été supprimé et remplacé par `AllocineDriver`.

- **Commande** : `php artisan scrape:cinema` (option `--source=<id>` pour ne relancer qu'une source précise) — inchangée, agnostique du driver.
- **Rôle** : réécrit `CinemaController::autoUpdateCinemaAllocine` + `autoUpdateCinemaAllocineLiens`/`Liens2` (legacy réel, `old/backEnd/.../CinemaController.php` lignes ~1214-1745). Découvre/actualise les fiches film (titre, réalisateur, casting, genres, synopsis, affiche, année) et crée/met à jour l'association salle+film+langue (`screenings`) ainsi que les **horaires précis** (`screening_times` : jour de semaine, heure, lien de réservation) — contrairement au scraper Pathé-Gaumont (dead-code) initialement documenté, **ce mécanisme scrape bien des horaires réels**.
- **Source de données** : `App\Services\Scraping\Cinema\AllocineDriver`, une source par salle active (`scraper_sources`, seedées via `ScraperSourcesSeeder` — 24 salles sur 27 lignes `t_cine`, celles ayant une URL AlloCiné exploitable). Endpoint : `GET https://www.allocine.fr/_/showtimes/theater-{id}/d-{Y-m-d}/` où `{id}` est l'identifiant de salle AlloCiné extrait de `t_cine.url` (`salle_gen_csalle=P0057.html` → `P0057`), interrogé une fois par jour de la fenêtre (`window_days`, 7 par défaut).
- **Pathé-Gaumont Wilson n'a pas de traitement spécifique** : son `t_cine.url` est aussi une URL AlloCiné (`P0057`) — elle suit exactement le même mécanisme que les 23 autres salles.
- **⚠️ Non re-vérifié en direct** : le sandbox de développement n'a pas d'accès sortant vers `allocine.fr`. Les noms de champs (`results[].movie.{internalId,title,genres[].translate,synopsis,poster.url,credits[].person,cast.edges[].node,data.productionYear}`, `results[].showtimes.*[].{diffusionVersion,startsAt,data.ticketing[].{provider,urls}}`) proviennent de la lecture directe du code source legacy réel, pas d'une réponse observée. **À valider dès la première exécution en environnement avec accès réseau sortant** (voir `scraper_runs` dans l'admin).
- **Corrections/simplifications vs. legacy** (voir docblock complet de `AllocineDriver`) :
  - **Fenêtre de programmation stable** : le legacy recalculait la borne basse de la semaine sur la date d'exécution du cron (bug : la variable `$dateMercredi` valait en réalité "aujourd'hui", pas le mercredi de la semaine), créant une nouvelle ligne `screenings` chaque jour au lieu de mettre à jour la même semaine. Ici, la fenêtre [mercredi de la semaine en cours → mardi suivant] est calculée une seule fois par exécution, peu importe le jour où le cron tourne.
  - **Fusion des 3 endpoints legacy en un seul passage idempotent** : le legacy avait besoin d'un second mécanisme (`autoUpdateCinemaAllocineLiens` + `Liens2`, table de staging `t_scrapping_tmp`, traitement par lots de 50) uniquement parce que sa fonction principale n'insérait le lien de réservation qu'à la création d'un horaire, jamais en mise à jour. Ici, chaque passage réécrit systématiquement `booking_url`, staging superflu.
  - Dédoublonnage des films par identifiant AlloCiné (`internalId` → `movies.external_ref`) plutôt que par slug recalculé sur le titre. Un repli best-effort (`Str::slug($titre)`) rattache les ~17 300 films déjà migrés depuis `t_cine_film` (qui n'ont pas cet identifiant) au lieu d'en créer des doublons, et rétro-remplit `external_ref` — non garanti à 100 %, à surveiller après le premier run réel.
  - Pas de pagination (`p-{n}`) : le contrôleur legacy actif n'en faisait pas non plus pour cette route — limite héritée, pas une régression.
  - Ne reproduit pas le lien "bande-annonce" du legacy (bug de copier-coller constaté : identifiant `cmedia` codé en dur, identique pour tous les films). Le vrai scraping de bande-annonce (`autoUpdateCinemaAllocineBA`, HTML) est une fonctionnalité distincte non reprise dans cette phase.
- **Bug Eloquent corrigé au passage** : `Screening::$casts` utilisait `'date'` sans format explicite — un `updateOrCreate` matchant sur une chaîne `'Y-m-d'` nue échouait alors silencieusement à retrouver une ligne déjà stockée en `'Y-m-d H:i:s'`, créant un doublon (constaté sur SQLite dans les tests ; MySQL tronque silencieusement une colonne `DATE`, donc invisible en production, mais le fix — cast `'date:Y-m-d'` — est correct indépendamment du moteur).
- **Logs/erreurs** : chaque exécution crée une ligne `scraper_runs` (found/created/updated/skipped, statut success/partial/failed, message d'erreur) consultable dans l'admin. Un échec sur une source n'interrompt pas les autres sources actives.
- **Tests** : `tests/Feature/ScrapeCinemaTest.php` (création, dédoublonnage par slug pour un film déjà migré, ré-exécution idempotente avec rafraîchissement du lien de réservation, entrée sans film ignorée, échec amont géré proprement, source inactive non exécutée).

### Relation manager "Séances" (`CinemaResource`)

Complément manuel au scraper : `App\Filament\Resources\CinemaResource\RelationManagers\ScreeningsRelationManager` (onglet "Séances" sur la fiche d'une salle) liste les `screenings` de la salle (film, langue, fenêtre de programmation, types de projection, avant-première/coup de cœur) et permet de créer/éditer/supprimer une séance — avec ses horaires (`screening_times`, jour de semaine 0-6 + heure + lien de réservation) saisis **inline** via un `Repeater` lié par relation (`->relationship('times')`), pas de navigation séparée. Utile pour les 3 salles non couvertes par `scrape:cinema` (inactives dans le legacy, pas d'URL AlloCiné) et pour corriger ponctuellement une séance scrapée. Tests : `tests/Feature/CinemaScreeningsRelationManagerTest.php` (page d'édition sans erreur fatale ; création réelle d'une séance + d'un horaire imbriqué via `Livewire::test()->mountTableAction()`, vérifiée en base).

### `redirects:audit` — détail (brief §15)

Repère les 404 fréquentes sans redirection associée. Nécessitait d'abord de **journaliser** les 404 réelles — jusque-là rien ne gardait trace de ce qui échouait, seulement de ce qui redirigeait avec succès (`redirects.hits_count`) :

- Nouvelle table `missed_redirects` (`path` unique, `hits_count`, `first_seen_at`, `last_seen_at`) — alimentée par `MissedRedirect::record($path)`, appelé depuis `Controller::redirectOrAbort()` (tous les contrôleurs de contenu) et `RedirectFallbackController`, juste avant le 404 final. `updateOrCreate`-like : incrémente si le chemin est déjà connu, ne duplique jamais.
- `php artisan redirects:audit` (`--min-hits=3` par défaut, `--limit=25`) : tableau trié par fréquence décroissante. Volontairement une simple liste, pas d'automatisation — décider qu'une 404 mérite une redirection (et vers où) reste un jugement humain.
- `MissedRedirectResource` (admin, groupe "SEO & Technique") : même donnée en continu dans l'admin (pas seulement au moment du cron), lecture seule + action "Écarter" (supprime une ligne non pertinente, ex. bruit de scanner) — pas de création/édition, cette liste n'est jamais saisie à la main.
- **Bug MySQL trouvé et corrigé avant tout commit** : la migration initiale déclarait `first_seen_at`/`last_seen_at` en `timestamp` NOT NULL sans défaut — MySQL en mode strict refuse deux colonnes timestamp NOT NULL sans valeur par défaut sur une même table (`SQLSTATE[42000]: ... Invalid default value`). Invisible sur SQLite (tests), révélé uniquement en migrant contre la vraie base MySQL locale. Corrigé en rendant les deux colonnes nullable (toujours renseignées en pratique par `MissedRedirect::record()`).
- Tests : `tests/Feature/RedirectsTest.php` (chemin inconnu journalisé et incrémenté sur répétition, redirection connue jamais journalisée comme manquée, commande filtrée par seuil).
- Vérifié en HTTP réel (`php artisan serve` + `curl`) : deux 404 de nature différente (résolution manuelle via `redirectOrAbort` et fallback générique) correctement journalisées et incrémentées en base MySQL réelle.

## 12. Plan de développement par phases (mise à jour post-décisions)

| Phase | Contenu | Statut |
|---|---|---|
| 1. Audit | Analyse complète ancien site + base — voir §1-6 | ✅ Terminé |
| 2. Architecture & BDD | Stack, schéma cible, plan de migration — voir §7-11 | ✅ Terminé |
| 3. Design system & layout | Scaffold Laravel + Filament, Tailwind config, composants Blade de base, layout public | ✅ Fait — composants de base + toutes les pages de contenu (annuaire/agenda/cinéma/actualités/annonces/homepage) construites dessus (§13) |
| 4. Administration | Resources Filament par entité, rôles/permissions | ✅ Fait — 21 ressources, gestion utilisateurs/rôles, dashboard stats (§13) |
| 5. Migration des données | Exécution des commandes `migrate:*` sur environnement local | ✅ Fait — contre `toulouseweb_old` réelle (§13) |
| 6. Annuaire | Listings, catégories, recherche, fiches payantes/gratuites, dépôt public | 🟡 Fait (§13) — reste : recherche géographique par RAYON (lat/lng), filtre par ville livré en attendant |
| 7. Agenda / événements / théâtre | Listing, filtres, calendrier, scraping événements, proposition publique | 🟡 Fait — scraping construit pour les 12 sources réelles de la liste de cron de production (§13), 10/12 pleinement fonctionnelles ; dépôt public livré |
| 8. Cinéma | Modèle, scraping AlloCiné réécrit (une source par salle), UI | ✅ Fait — vérifié en direct (25/25 sources, §13) |
| 9. Annonces | Dépôt public, modération admin, catégories dynamiques | ✅ Fait (§13) |
| 10. Homepage | Slider admin, sections dynamiques | ✅ Fait — vérifiée avec les vraies données migrées (§13) |
| 11. SEO/GEO, URLs, redirections | `seo_meta`, sitemap, redirections, structured data | 🟡 Fait — redirections 301, sitemap.xml, robots.txt, canonical/OG/Twitter/JSON-LD opérationnels (§13) |
| 12. Performance & sécurité | Cache, index, audit sécurité complet | 🟡 Sécurité amorcée (en-têtes, uploads, cookies — §13) ; audit de performance fait, 2 index manquants corrigés (§13) |
| 13. Tests | Tests fonctionnels critiques (modération, migration, SEO) | 🟡 138 tests / 376 assertions couvrant tous les modules livrés ; pas de campagne de charge/perf dédiée |
| 14. Déploiement | Procédure cPanel, cron, checklist mise en prod | 🔜 À venir |

Ce tableau est mis à jour à la fin de chaque phase.

## 13. État réel de l'implémentation (mis à jour au fil du code)

Cette section reflète ce qui existe vraiment dans le dépôt, pas seulement ce qui est planifié — à consulter en premier avant de reprendre le travail (voir README.md §Mémoire du projet).

### Scaffold (Phase 3, partiel)

- Projet Laravel 12 (PHP 8.2) à la racine du dépôt (à côté de `old/`, conservé intact). `.env` pointe sur `toulouseweb` (MySQL local), plus une connexion secondaire `legacy` (config/database.php) vers `toulouseweb_old` en lecture seule pour la migration.
- Session/queue/cache en driver `database` (cohérent avec la décision hébergement mutualisé, §7).
- Packages installés : `filament/filament` (admin), `filament/spatie-laravel-media-library-plugin`, `spatie/laravel-permission`, `spatie/laravel-medialibrary`, `spatie/laravel-sluggable`, `spatie/laravel-sitemap`. Tailwind 4 + Vite déjà fournis par le scaffold Laravel par défaut — thème/tokens visuels du design system (§19 du brief) pas encore personnalisés.
- Panel Filament installé sur `/admin`. Accès restreint aux utilisateurs ayant un rôle (`User::canAccessPanel`), rôles créés par `database/seeders/RolesAndAdminSeeder.php` (`super_admin`, `admin`, `editor`, `moderator`) avec un compte super-admin initial (email du propriétaire du projet, mot de passe temporaire `ChangeMe!ToulouseWeb2026` — **à changer dès la première connexion**).

### Base de données cible (Phase 2 → implémentée)

Toutes les migrations du schéma cible décrit en §9 sont écrites et appliquées sur `toulouseweb` (fichiers `database/migrations/2026_08_23_140*.php`, regroupées par domaine : annuaire, agenda, cinéma, annonces, actualités, homepage/contact, SEO/redirections, click_events, scraping). Tables `permissions`/`model_has_roles`/etc. (Spatie) et `media` (Spatie Media Library) également en place.

### Modèles Eloquent

Tous les modèles du schéma cible existent dans `app/Models/` avec leurs relations, `HasSlug` (spatie/laravel-sluggable), `SoftDeletes` où pertinent, et deux traits transversaux dans `app/Models/Concerns/` :
- `HasSeoMeta` : relation `morphOne` vers `SeoMeta` + `resolveSeo()` déléguant à `App\Services\Seo\SeoResolverService`.
- `Trackable` : relation `morphMany` vers `ClickEvent`, utilisée par le futur affichage des stats par entité.

`Category::booted()` dérive automatiquement `level` depuis le parent (remplace la logique SQL brute `getChildNiveauByParent` du `CategoryController` legacy).

### Services transversaux

- `App\Services\Seo\SeoResolverService` : résout title/description/canonical/robots/og_image/structured_data d'une entité — valeur admin (`seo_meta`) si renseignée, sinon génération automatique à partir des attributs du modèle (implémente le principe "SEO personnalisé -> sinon génération automatique" du brief §13). **Pas encore branché sur les vues publiques** (aucune vue publique n'existe encore, Phase 6+).
- `App\Services\Stats\ClickTrackingService` + `App\Http\Controllers\ClickTrackingController` : endpoint unique `POST /track-click` (throttlé 60/min), enregistre n'importe quel clic (`entity_type`, `entity_id`, `context`, referrer, user-agent, IP hashée). Répond à la demande explicite du client de statistiques étendues à chaque clic du site. Câblé (soit en `data-track="type:id:contexte"` direct, soit via le prop `:track=` de `x-ui.card`, voir `resources/js/track-click.js`) sur : `listing`, `event`, `movie`, `news`, `classified`, `category`, `partner_site`, `slider` — couvre en pratique toutes les entités de contenu public. **Correction** : une première rédaction de cette section affirmait à tort que les actualités n'étaient pas suivies — vérification faite avec `grep -o ':track="'` (et pas seulement `data-track="` en dur), `news` est bien tracké sur `actualites/index`, `actualites/show` et les cartes homepage.

### Administration Filament (Phase 4, amorcée)

21 ressources créées sous `app/Filament/Resources/`, groupées par domaine dans la navigation (Annuaire, Agenda, Cinéma, Annonces, Actualités, Accueil, Contact & Contenu, SEO & Technique, Réglages) :

| Ressource | Particularités déjà codées |
|---|---|
| `CategoryResource` | Niveau auto-dérivé, slug auto-généré depuis le nom |
| `ListingResource` | Distinction visuelle fiches gratuites/payantes, section contenu enrichi conditionnelle (`tier === 'paid'`), upload logo/galerie via Spatie Media Library, catégories/équipements en relation many-to-many, bloc SEO imbriqué (`->relationship('seoMeta')`) |
| `EventResource` | Catégories multiples (dont "theatre"), statuts avec badges colorés, filtre par catégorie/statut |
| `EventCategoryResource` | Sélecteur de couleur (`ColorPicker`) |
| `NewsResource` | Éditeur riche (`RichEditor`), action rapide "Publier" pour les news en attente |
| `ClassifiedResource` | **Workflow de modération strict implémenté** : actions "Valider"/"Refuser" dédiées (jamais d'édition directe du statut en masse), badge de compteur d'annonces en attente dans la sidebar |
| `SliderResource` | Gestion des emplacements (`slider_placements`) via `CheckboxList` avec sauvegarde relationnelle custom |
| `RedirectResource` | Type de redirection 301/302 en select, compteur de hits en lecture seule |
| `CinemaResource`, `MovieResource`, `ClassifiedCategoryResource`, `NewsCategoryResource`, `AreaResource`, `AmenityResource`, `ContactMessageResource`, `PartnerSiteResource`, `ScraperSourceResource` | Générées avec `--generate` (formulaires/tables auto-inférés du schéma), pas encore personnalisées en profondeur |
| `MissedRedirectResource` | Lecture seule + action "Écarter" (jamais de création/édition manuelle, voir §11) |
| `UserResource` | Rôles en relation many-to-many (`Select` multiple, au moins un requis), mot de passe haché à la volée (`dehydrateStateUsing`), non déhydraté si laissé vide en édition, suppression de son propre compte masquée |
| `RoleResource` | Nom de rôle seul (pas de permissions granulaires, voir docblock) |

**Fait depuis** : relation manager Séances sur `CinemaResource` (Phase 8) ; page "Paramètres du site" (SEO/Analytics globaux inclus, voir ci-dessous) ; `MissedRedirectResource` (§11) ; gestion utilisateurs/rôles (`UserResource`/`RoleResource`, voir ci-dessous).

**Reste à faire côté admin** : rien d'identifié pour l'instant au-delà de ce qui est déjà listé ailleurs (dashboard SEO/redirections avancé, granularité de permissions si un besoin se présente).

### Gestion utilisateurs/rôles (brief §12/§18)

Jusqu'ici seulement possible via `RolesAndAdminSeeder`/tinker, aucune interface. `UserResource` et `RoleResource` (groupe "Réglages") comblent ce manque :

- `UserResource` : nom, email, mot de passe (haché, optionnel en édition — laisser vide ne le modifie pas), rôles (`Select` multiple lié par relation, **au moins un requis**). Suppression de son propre compte masquée dans la liste ET sur la fiche (évite un verrouillage accidentel hors de l'admin).
- `RoleResource` : nom de rôle seul — ce projet n'a pas de permissions granulaires (un rôle donne simplement accès au panel, sans distinction de capacités entre rôles). À enrichir avec de vraies permissions Spatie si un besoin de granularité apparaît (ex. "moderator" limité aux annonces/commentaires) — décision produit à prendre le moment venu.
- **Correction apportée à `User::canAccessPanel()`** : vérifiait auparavant une liste figée de 4 noms de rôle (`super_admin`, `admin`, `editor`, `moderator`). Depuis que les rôles sont administrables, cette liste en dur serait devenue un piège silencieux : créer un nouveau rôle depuis l'admin et l'assigner à un utilisateur n'aurait donné accès à rien tant que le code n'aurait pas aussi été mis à jour. Remplacé par une vérification générique (`$this->roles()->exists()`) — n'importe quel rôle donne désormais accès.
- Tests : `tests/Feature/UserRoleManagementTest.php` — accès panel refusé sans rôle, accès accordé avec un rôle **custom** (pas dans l'ancienne liste figée, pour verrouiller la régression), création d'utilisateur avec mot de passe haché, création sans rôle rejetée, suppression de son propre compte impossible, création d'un nouveau rôle. **Piège rencontré en testant** : un `Select` lié par `relationship()` attend la CLÉ du modèle en état de formulaire (l'id du rôle), pas son nom affiché — un premier jet du test passait `'roles' => ['editor']` (le nom) et provoquait une vraie `QueryException` (FK invalide), corrigé en passant `$role->id`.

### Dashboard admin — statistiques de clics (brief : "chaque clic... doit être ajouté dans cette statistique")

3 widgets Filament (`app/Filament/Widgets/`, auto-découverts via `discoverWidgets()` dans `AdminPanelProvider`, affichés sur le tableau de bord par défaut) :

- `ClicksOverview` (`StatsOverviewWidget`) : total de clics aujourd'hui / 7 jours / 30 jours, toutes entités confondues.
- `ClicksByTypeChart` (`BarChartWidget`) : répartition des clics par type d'entité sur 30 jours.
- `TopClickedEntities` (widget custom, pas `TableWidget`) : top 10 des entités les plus cliquées tous types confondus, avec libellé humain résolu (`App\Services\Stats\EntityLabelResolver`) — widget custom car la requête agrégée (`GROUP BY entity_type, entity_id`) ne correspond à aucun modèle Eloquent unique exploitable par le composant Table de Filament.

`App\Services\Stats\ClickTrackingService` complété avec `totalCount()`, `totalsByType()`, `topEntities()`. `App\Services\Stats\EntityLabelResolver` fait correspondre chaque `entity_type` (chaîne libre côté frontend) à un modèle + colonne d'affichage — **à tenir à jour à chaque nouveau type de clic suivi**.

**Bug trouvé et corrigé en construisant ce dashboard** (avant même un premier commit, pas en production) :
- Le lien de case de calendrier agenda (Phase 7 précédente) portait `data-track="agenda_calendar_day:{date}:..."` — mais `entity_id` DOIT être un entier (`ClickTrackingController` valide `'entity_id' => ['required', 'integer']`, et `track-click.js` fait `Number(entityId)`) ; une date ("2026-08-19") donne `NaN` → `null` en JSON → rejeté par la validation. Échec silencieux (l'appel `fetch`/`sendBeacon` avale l'erreur), jamais remonté à l'utilisateur. Retiré : une case de calendrier n'est pas une entité au sens du brief, contrairement à une fiche/un film/une bannière.
- `EntityLabelResolver` appelait `Model::withTrashed()->find()` uniformément, mais seuls `Listing`/`Event`/`Classified` utilisent `SoftDeletes` — `Movie`/`Category`/`PartnerSite`/`Slider` n'ont pas cette méthode (`BadMethodCallException` si jamais atteint). Corrigé en repli sur `find()` simple partout.
- **Piège Filament découvert en testant** : les widgets sont **lazy par défaut** (`Filament\Support\Concerns\CanBeLazy`, `$isLazy = true`) — leur contenu réel n'est rendu qu'après un aller-retour Livewire déclenché par un observateur d'intersection JS côté navigateur. Un test HTTP serveur (`$this->get('/admin')`, pas de JS) ne voit donc que des widgets vides (`"data":[]`) au premier chargement. Désactivé (`$isLazy = false`) sur les 3 widgets pour un affichage immédiat, à la fois pour l'utilisateur (pas d'attente perceptible sur un dashboard qui n'a rien de coûteux à charger) et pour la testabilité.

Tests : `tests/Feature/AdminDashboardStatsTest.php` (rendu avec de vrais clics enregistrés, rendu sans clic sans erreur).

### Paramètres du site (`Filament\Pages\SiteSettings`, brief §13)

Remplace les valeurs codées en dur dans `components/layouts/app.blade.php` (nom du site, description, image OG par défaut) et le pied de page — **aucune table legacy équivalente** (`t_entete` est un système différent : des overrides SEO par page d'annuaire, déjà couvert par `seo_meta` — pas des réglages globaux), fonctionnalité entièrement nouvelle.

- `App\Models\SiteSetting` : une seule ligne (singleton, `SiteSetting::current()` la crée si absente avec des valeurs par défaut cohérentes avec l'existant) — `site_name`, `tagline`, `description`, `logo`, `default_og_image`, `email`, `phone`, `address`, 5 champs de réseaux sociaux (`socialLinks()` retourne les non-vides, pour le `sameAs` du JSON-LD), `google_analytics_id`, `google_site_verification`.
- `App\Filament\Pages\SiteSettings` : page Filament simple (pas un Resource — rien à lister), formulaire en 4 sections (Identité, Coordonnées, Réseaux sociaux, **SEO & Analytics**), upload logo/image OG via `FileUpload`.
- Consommé par `components/layouts/app.blade.php` (title/description par défaut, meta OG, JSON-LD Organization avec `name`/`logo`/`description`/`sameAs`, balise `google-site-verification` et script `gtag.js` **seulement si renseignés** — pas de script chargé quand aucun identifiant Analytics n'est configuré), `components/site/header.blade.php` (logo si renseigné, sinon repli visuel identique à avant) et `components/site/footer.blade.php` (nom, description, liens sociaux, copyright).
- **Vrai logo ToulouseWeb** (26/08/2026, demande client explicite) : `SiteSetting::current()` pointe par défaut vers `/branding/toulouseweb-logo.png` — le VRAI logo de production, récupéré directement sur `https://toulouseweb.com/_nuxt/img/logo.c085ee1.png` et confirmé **identique octet pour octet** (MD5) à la copie déjà présente dans `old/client-app/assets/img/logo.png` (donc pas une supposition — vérifié). Volontairement commité en asset STATIQUE (`public/branding/`), PAS uploadé via le disque `public` habituel (`storage/app/public/`, ignoré par git — réservé au contenu réellement déposé en environnement réel, voir §16) : un logo de marque doit être présent dès un premier `git clone`, pas dépendre d'un re-upload manuel. Reste modifiable depuis l'admin (`FileUpload` de `SiteSettings`, qui écrirait alors bien sur le disque `public` et prendrait le dessus).
  - **Limite technique découverte** : ce logo réel est un texte BLANC sur fond transparent (prévu pour un fond sombre côté site legacy) — invisible tel quel sur l'entête clair de cette refonte. Plutôt que d'utiliser un logo à moitié invisible ou de refondre toute la palette de l'entête, celui-ci est affiché dans un petit encart sombre (`bg-ink-900` arrondi) au sein de l'entête clair — le pied de page (déjà à fond sombre) l'affiche nativement sans encart.
  - **Favicon** : la coccinelle de la marque (`public/branding/toulouseweb-icon.png`, récupérée sur `https://toulouseweb.com/apple-touch-icon-180x180-precomposed.png`) posée en `<link rel="icon">`/`<link rel="apple-touch-icon">` dans le layout — remplace l'absence totale de favicon explicite (`public/favicon.ico` générique Laravel restait le seul repli).
  - Tests : `tests/Feature/SiteSettingsTest.php` (asset réel présent sur disque + référencé dans le HTML rendu, entête ET pied de page, favicon).
- **"Page SEO globale" (brief, reste à faire historique)** : le title/description/canonical/OG par ENTITÉ était déjà couvert (`seo_meta` + `SeoResolverService`, y compris la homepage via `Page::where('key','home')`). Ce qui manquait réellement était les réglages qui n'appartiennent à AUCUNE entité — `google_analytics_id`/`google_site_verification` ci-dessus. Au passage, `SeoResolverService::generateTitle()`/`generateDescription()` (repli automatique quand aucun `seo_meta` n'est renseigné) avaient "ToulouseWeb" codé en dur — remplacé par `SiteSetting::current()->site_name`, cohérent avec le reste du module. `public/robots.txt` reste un fichier statique non administrable — non traité ici (hors périmètre demandé), à reconsidérer si un besoin réel se présente.
- **Bug préexistant découvert et corrigé au passage** : la clé JSON-LD `'@context'` écrite non échappée dans le Blade était interprétée par le compilateur comme la directive `@context` (façade `Context`, Laravel 11+), corrompant tout le JSON-LD Organization en production silencieusement (jamais détecté avant faute d'avoir vérifié le HTML réellement rendu, pas seulement `assertOk()`). Corrigé en échappant `'@@context'`. À surveiller : tout futur JSON-LD écrit directement en Blade doit faire attention à ce piège.
- Tests : `tests/Feature/SiteSettingsTest.php` (accès admin uniquement, sauvegarde réelle via `Livewire::test()->fillForm()->call('save')`, vérification que la homepage reflète bien des valeurs personnalisées dans le JSON-LD rendu, et que les balises Analytics/vérification n'apparaissent QUE lorsqu'elles sont configurées).

### Tests

`tests/Feature/AdminPanelSmokeTest.php` : vérifie qu'un invité est bien redirigé, qu'un utilisateur sans rôle est bloqué (403), et que l'index + le formulaire de création de chaque ressource sensible se rendent sans erreur serveur. Sert de garde-fou de non-régression pendant la suite du développement — à lancer via `php artisan test` avant chaque commit important (tourne sur SQLite en mémoire, n'impacte jamais la base `toulouseweb`).

### Design system & Homepage (Phase 3 / Phase 10, amorcées)

- **Tokens visuels** (`resources/css/app.css`, Tailwind 4 CSS-first) : palette `brand` (terracotta/brique, couleur de la "Ville Rose"), `ink` (bleu-gris profond pour texte/nav), `accent` (doré, mises en avant ponctuelles) ; typographies auto-hébergées via `@fontsource-variable` (`Outfit Variable` pour les titres, `InterVariable` pour le corps — pas de dépendance à Google Fonts).
- **Composants Blade réutilisables** (`resources/views/components/`) : `layouts.app` (layout public avec meta SEO/OG/Twitter Card/JSON-LD Organization résolus dynamiquement), `site.header` (nav responsive + menu annuaire en dropdown, Alpine.js), `site.footer` (liens + portails partenaires), `site.hero-slider` (carrousel administrable, autoplay/pause au survol, indicateurs), `ui.button`, `ui.badge`, `ui.card`, `ui.section-heading` — un seul langage visuel partagé par toutes les pages à venir (répond au brief §19).
- **Alpine.js** (`resources/js/app.js`) pour l'interactivité légère (menu mobile, dropdown, slider) sans framework JS lourd — cohérent avec la priorité performance/SEO (rendu serveur Blade).
- **Tracking de clics câblé** (`resources/js/track-click.js`) : tout élément avec `data-track="type:id:contexte"` envoie un événement à `/track-click` via `navigator.sendBeacon` (non bloquant). Déjà posé sur les cartes homepage (actus, agenda, cinéma, annuaire, annonces, sliders, portails partenaires) — modèle à réutiliser sur toutes les pages futures.
- **`HomeController`** assemble la homepage à partir des vrais modèles (slider actif sur `home`, dernières actus/événements à venir/films/fiches payantes/annonces publiées, catégories de niveau 0) — remplace la maquette 3-colonnes du legacy par une page en sections empilées orientées découverte (brief §4).
- **`Page` model** (+ `PageResource` Filament) : porte le SEO des pages statiques (accueil, contact, pages vitrine...) via `seoMeta` — nécessaire pour que l'accueil ait un title/description administrables.
- **Bug corrigé pendant l'implémentation** : `SeoMeta` n'avait pas de `$table` explicite — Eloquent cherchait `seo_metas` (pluriel auto) alors que la migration crée `seo_meta` (singulier). Sans ce correctif, **toute** résolution SEO (Listing, Event, Category, News, Cinema, Movie, Page...) aurait échoué en production. Toujours vérifier ce genre de désaccord singulier/pluriel après une migration écrite à la main.
- **`DemoContentSeeder`** (`database/seeders/DemoContentSeeder.php`) : jeu de données fictif (restaurants, événements, films, actus, annonces, slider, partenaires) pour valider visuellement la homepage/admin en local. **Ne jamais exécuter en production** — à vider avant la vraie migration (Phase 5).
- Tests : `tests/Feature/HomepageTest.php` (rendu à vide + avec contenu, toutes sections).

### Migration des données (Phase 5)

10 commandes Artisan sous `app/Console/Commands/Migration/`, exécutées dans l'ordre contre la vraie base `toulouseweb_old` (connexion `legacy`), idempotentes (rejouables sans dupliquer, via `legacy_id`/`legacy_code`) et journalisées dans `storage/logs/migration/<domaine>.log` :

| Commande | Domaine | Table(s) source | Notes |
|---|---|---|---|
| `migrate:reference-data` | Catégories, lieux, équipements, catégories agenda/annonces/actus, langues/types cinéma | `t_category`, `t_areas`, `t_icone`, `t_agenda_categories`, `t_cine_lang`, `t_cine_type_projection`, `t_annonce_category`, `t_news_cat` | Doit tourner en premier (toutes les autres en dépendent) |
| `migrate:listings` | Fiches annuaire | `t_article`, `t_art_categ`, `t_encadre_icone`, `t_carousel` | Images de galerie **non transférées** (fichiers absents du dépôt, voir §16 du brief) |
| `migrate:events` | Agenda | `t_agendas`, `t_agenda_cat` | Corrige le bug FK legacy `id_area` ; statut dérivé du flag ET de la date réelle |
| `migrate:cinema` | Salles, films, séances, horaires, commentaires | `t_cine`, `t_cine_film`, `t_cine_projection`, `t_cine_proj_heures`, `t_cine_proj_types`, `t_cine_comment` | Voir correction de schéma ci-dessous (horaires hebdomadaires récurrents) |
| `migrate:news` | Actualités + commentaires | `t_news`, `t_news_comment` | Catégorie résolue via `legacy_code` (le legacy utilise des codes texte, pas des IDs numériques) |
| `migrate:sliders` | Sliders homepage/pages | `t_sliders`, `t_slider_place`, `t_slider_page` | |
| `migrate:contacts` | Messages de contact actifs | `t_contact_us` | `t_contacts` (2001-2014, obsolète) volontairement exclu, voir audit §4 |
| `migrate:seo` | Métadonnées SEO par entité | `t_seo_entity`, `t_seo_groupe` | Voir mapping des 8 groupes dans le code ; les blocs `ext_*`/`se_h1..h6` (remplissage SEO 2010-2015) ne sont pas repris |
| `migrate:redirects` | Amorce des redirections 301 | `slug_old`/`slug` de `t_article`/`t_news`/`t_cine_film`/`t_category` | Portée volontairement limitée — audit complet des URLs à faire en Phase 11 (voir avertissement affiché par la commande) |
| `migrate:click-stats --truncate` | Historique de clics | `t_stat_counter` (~2,78M lignes) | Insertion brute par lots de 1000, query log désactivé — la seule commande qui nécessite `--truncate` pour être rejouée |

**Corrections de schéma découvertes en migrant les vraies données** (au-delà de la conception initiale, §9) :
- **Cinéma — modèle horaire corrigé** : le legacy ne stocke pas des séances à date fixe mais un gabarit hebdomadaire récurrent. `t_cine_projection` porte une fenêtre de validité (`start_date`/`end_date`, absente du schéma initial — ajoutée sur `screenings`) et `t_cine_proj_heures.jour` est un **index de jour de semaine (0-6)**, pas une date calendaire (`screening_times.day` renommé `weekday`, cast date retiré). La contrainte unique `(cinema_id, movie_id, language_id)` posée initialement était trop stricte (le legacy a plusieurs projections pour un même triplet, distinguées par leur fenêtre de validité) — remplacée par un index simple.
- **Largeurs de colonnes** élargies après rejet SQL par la vraie donnée : `areas.phone`/`listings.phone`/`contact_messages.phone`/`classifieds.contact_phone` (30→255, certains champs "téléphone" legacy contiennent du texte libre), `areas.address`/`listings.address` (255→500), `listings.reservation_url`/`click_collect_url` (255→500), `event_categories.color` (20→50, valeurs `rgba(...)`), `events.booking_url` et `screening_times.booking_url` (255→500/1000, URLs de billetterie avec paramètres UTM longs).
- **Coordonnées GPS invalides** : une salle de cinéma avait une longitude corrompue (`3492220`) — filtrée et mise à `null` avec avertissement au lieu de planter l'import (`MigrateCinema::validCoordinate()`).
- **Bug évité** : `migrate:seo` aurait initialement créé une page "accueil" en double (collision avec la page `home` déjà migrée) — corrigé pour réutiliser la page existante par slug avant d'en créer une nouvelle.

**Bonne surprise sur l'encodage** : contrairement à la crainte de l'audit (§3.1), les tables InnoDB/utf8mb4 examinées en détail (`t_article`, `t_agendas`) se sont révélées **correctement encodées** une fois vérifiées octet par octet (apostrophes typographiques ’, tirets – etc. corrects) — l'apparence de mojibake constatée pendant l'audit initial provenait de l'affichage dans le terminal Windows/Git Bash, pas d'une corruption réelle en base. `LegacyCleaner::text()` reste en place comme filet de sécurité pour les tables MyISAM/latin1 réellement suspectes (non vérifiées individuellement), mais la perte de données par corruption est probablement bien moindre que redouté.

**Hypothèses de mapping de statut posées faute de documentation métier** (à confirmer avec le client, ajustables en une ligne dans chaque commande) :
- `t_article.statut` : 0→archived, 1→published, 2→pending.
- `t_news.is_enabled` : D→archived, T→published, F→pending, S→archived (pas d'équivalent "rejected" pour les news).
- `t_agendas.status` : 1→published (si date future), sinon expired/draft selon la date réelle ; 5/6→cancelled.

**Bug corrigé après coup — normalisation des emplacements de sliders** : les noms de page côté legacy (`t_slider_page.name`) sont français/abrégés (`accueil`, `bannonces`, `lanuit`, `rencontres`, `billboardG`/`billboardD`...), différents de la convention du nouveau site (`home`, `annonces`...). `MigrateSliders::PAGE_MAP` les normalise, en mappant explicitement à `null` (donc ignorés) les emplacements qui n'ont plus de sens dans le nouveau design (`rencontres` : module archivé ; `billboardG`/`billboardD` : skyscrapers de l'ancienne homepage 3-colonnes, absents de la nouvelle). **Piège PHP rencontré et corrigé** : `self::PAGE_MAP[$name] ?? $name` ne fonctionne PAS pour mapper vers `null` — l'opérateur `??` traite une valeur `null` explicite comme "absente" et retombe sur `$name` ; il faut `array_key_exists($name, PAGE_MAP) ? PAGE_MAP[$name] : $name`. À garder en tête pour tout futur mapping legacy avec des cibles `null` intentionnelles.

### Résultat final de la migration (vérifié en base, 2026-08-23)

| Table | Lignes migrées | Table | Lignes migrées |
|---|---|---|---|
| `categories` | 1 447 | `news` | 6 191 |
| `areas` | 3 845 | `news_comments` | 2 (12 ignorés, marqués supprimés en legacy) |
| `amenities` | 19 | `sliders` | 135 |
| `listings` | 2 978 | `slider_placements` | 810 |
| `listing_category` | 9 414 | `contact_messages` | 54 |
| `listing_amenity` | 391 | `seo_meta` | 1 294 |
| `event_categories` | 25 | `redirects` | 6 710 (amorce, voir limite ci-dessus) |
| `events` | 18 724 (299 ignorés, date invalide) | `click_events` | 2 454 647 (332 099 ignorés, type/entité non résolus) |
| `cinemas` | 28 | `pages` | 17 |
| `movies` | 17 304 | `classifieds` | 0 (volontaire, module non migré) |
| `screenings` | 40 740 | | |
| `screening_times` | 305 913 | | |
| `movie_comments` | 8 | | |

Tous les tests automatisés (31) passent après migration, y compris avec les corrections de schéma ci-dessus.

### Pages publiques annuaire / agenda / cinéma (Phases 6-8, partiel)

- **Annuaire** (`ListingController`, `resources/views/annuaire/`) : `/annuaire` (grille + sidebar catégories + recherche), `/annuaire/{category}` (inclut automatiquement les sous-catégories), `/annuaire/fiche/{listing}` (fiche détail), **`/annuaire/deposer`** (dépôt public, voir ci-dessous). Distinction stricte gratuite/payante appliquée dans la vue (brief §5) : une fiche gratuite n'affiche jamais email/site web/description riche même si ces champs sont renseignés en base. Structured data `LocalBusiness` ou `Restaurant` (via `Listing::isRestaurant()`) sur la fiche détail.
- **Agenda** (`EventController`, `resources/views/agenda/`) : `/agenda` (liste + filtre catégorie + recherche + navigation date + **calendrier visuel**, `?view=calendar`), `/agenda/{slug}` résout **catégorie d'abord, événement ensuite** sur la même URL — c'est ce qui donne au menu THÉÂTRE (`/agenda/theatre`) sa propre URL sans être une entité séparée, conformément au brief §6. Structured data `Event` (avec `Offer`/`Place` si prix/lieu connus).
- **Cinéma** (`CinemaController`, `resources/views/cinema/`) : `/cinema` (films actuellement programmés + liste des salles), `/cinema/films/{movie}` (séances groupées par salle, avis), `/cinema/salles/{cinema}` (films groupés par salle). "Actuellement programmé" = au moins une séance dont la fenêtre `start_date`/`end_date` couvre aujourd'hui. Structured data `Movie`/`MovieTheater`.
- **`x-ui.breadcrumb`** : fil d'Ariane visuel + `BreadcrumbList` JSON-LD, réutilisé sur les 3 domaines.
- **Bug réel corrigé pendant l'implémentation** : `CinemaController::currentlyValid()` était type-hintée `Builder` strictement, mais reçoit un `Relation` (`HasMany`) quand appelée depuis une closure de eager-loading contraint (`$movie->load(['screenings' => fn ($q) => ...])`) — `TypeError` sur **toute** fiche film/salle. Corrigé en acceptant `Builder|Relation`. Symptôme observé avant correctif : requêtes très lentes (jusqu'à 68s en premier appel, compilation Blade comprise) puis 500 — bon rappel de toujours vérifier `storage/logs/laravel.log` plutôt que de se fier à l'apparence d'un timeout réseau.
- **Simplification assumée** : les URLs de catégorie annuaire sont à un seul segment (`/annuaire/{slug}`, résolu à n'importe quel niveau de la hiérarchie) plutôt que de reproduire le chemin imbriqué `/annuaire/cat/scat1/scat2` du legacy — plus simple et tout aussi indexable ; à revoir si le client tient à la profondeur visible dans l'URL.
- Tests : `tests/Feature/PublicContentPagesTest.php` (9 tests : rendu index/détail, statuts publiés/non publiés, résolution de slug agenda, film sans séance courante, calendrier).
- Vérifié en conditions réelles : les routes testées en HTTP contre les vraies données migrées (`php artisan serve` + `curl`), pas seulement via les tests SQLite.

**Calendrier visuel agenda** (`?view=calendar` sur `/agenda` et `/agenda/{categorie}`, brief §6) : grille mensuelle (6 semaines, lundi en premier), un point sur les jours ayant au moins un événement, navigation mois précédent/suivant (`?month=Y-m`), clic sur un jour = bascule vers la vue liste filtrée sur ce jour (réutilise le filtre `?date=` déjà existant). **Simplification assumée** : le comptage par jour se base sur `start_date` uniquement (jour de début), pas sur toute la plage `start_date`→`end_date` — sinon un festival d'une semaine « remplirait » toute la vue calendrier de points. Le filtre par jour précis (`?date=`, vue liste) reste exact, lui.

**Bug préexistant trouvé et corrigé en construisant cette vue** : plusieurs `<x-ui.button href="{{ ... }}">` (navigation veille/lendemain, réinitialiser) utilisaient `href="{{ expr }}"` au lieu de `:href="expr"` — la première forme échappe la valeur AVANT de la passer au composant, qui l'échappe une seconde fois lui-même (`href="{{ $href }}"` dans `components/ui/button.blade.php`), transformant tout `&` de séparation de paramètres en `&amp;amp;` et cassant l'URL dès que la requête portait **au moins deux** paramètres simultanés (ex. `?date=...&q=...`) — invisible avec un seul paramètre, jamais détecté avant faute d'avoir testé une combinaison à 2 paramètres. Corrigé (3 occurrences pré-existantes + 2 nouvelles dans le calendrier). Test de non-régression dédié : `test_agenda_date_navigation_does_not_double_encode_with_multiple_query_params`. **À vérifier ailleurs** : ce piège (`href="{{ }}"` vs `:href="..."`) peut exister sur d'autres composants Blade custom du projet, pas auditée exhaustivement au-delà de `x-ui.button`.

**Dépôt public de fiche annuaire** (`/annuaire/deposer`, brief §5) — même modèle que le dépôt d'annonce (Phase 9) : workflow de modération STRICT et non contournable, `ListingController::store()` force toujours `tier = 'free'` et `status = 'pending'`, jamais de valeur envoyée par le visiteur (testé explicitement : tentative d'injection de `status`/`tier` dans le payload, sans effet). Honeypot anti-spam nommé `url_verification` (pas `website`, comme pour les annonces/contact) — `Listing` a un vrai champ `website` fillable, un nom identique aurait fait échouer toute soumission légitime renseignant son site. Une seule catégorie sélectionnable côté public (l'admin peut en ajouter via `ListingResource` après validation). Lien "+ Ajouter mon établissement" sur `/annuaire` (sidebar + état vide). Tests : `tests/Feature/PublicFormsAndNewsTest.php` (statut/tier toujours forcés, fiche non visible tant que `pending`, honeypot rejeté). Vérifié en HTTP réel (`php artisan serve` + `curl`) : formulaire, noms de champs, non-régression du routage catégorie (`/annuaire/deposer` doit être déclaré avant la route wildcard `/annuaire/{categorySlug}`, même piège que pour les annonces).

### Actualités, Annonces et Contact publics (Phase 9 + brief §11)

- **Actualités** (`NewsController`, `resources/views/actualites/`) : `/actualites`, `/actualites/{slug}` (résout catégorie puis article, même pattern que l'agenda — cohérence délibérée entre domaines). Corrige au passage les liens déjà présents sur la homepage (`/actualites/{slug}`) qui pointaient vers des routes inexistantes. Structured data `NewsArticle`.
- **Annonces** (`ClassifiedController`, `resources/views/annonces/`) : `/annonces`, `/annonces/{slug}` (catégorie ou annonce), `/annonces/deposer` (formulaire public) + `POST /annonces`. **Le workflow de modération est non contournable par construction** : `store()` force toujours `status = 'pending'` quoi que le visiteur envoie (même une tentative d'injection explicite de `status=published` dans le payload est ignorée, testé) ; seules les actions admin `Valider`/`Refuser` de `ClassifiedResource` changent ce statut. Honeypot anti-spam (`website`, champ invisible en CSS) sur ce formulaire et celui de contact.
- **Contact** (`ContactController`, `resources/views/contact/`) : `/contact`, page refaite (brief §11), stockage dans `contact_messages` (déjà administrable), throttle 5/min + honeypot.
- **Bug réel corrigé** : `NewsCategory` et `ClassifiedCategory` avaient été créés sans le trait `HasSeoMeta` (oubli lors du scaffold initial) — `resolveSeo()` plantait en `BadMethodCallException` dès qu'une page catégorie actualités était visitée. Détecté par le test automatisé, pas en production.
- Tests : `tests/Feature/PublicFormsAndNewsTest.php` (8 tests, dont 3 dédiés à la non-contournabilité de la modération : statut forcé, injection de `status` ignorée, honeypot).
- Vérifié en HTTP réel contre les données migrées.

### SEO/GEO, redirections et sitemap (Phase 11, amorce)

- **Redirections 301** (`Controller::redirectOrAbort()`, appelée par chaque contrôleur de fiche/détail avant son 404 final) : consulte la table `redirects` (6 710 entrées migrées, §10) et incrémente `hits_count` à chaque déclenchement.
- **Piège réel rencontré et corrigé** : `Route::fallback()` (approche initiale) ne fonctionne QUE pour des URLs dont la forme ne correspond à AUCUNE route déclarée. Or l'essentiel des redirections migrées partage la même forme que les routes actuelles (`/annuaire/fiche/{ancien-slug}` → route existante `/annuaire/fiche/{slug}`), donc le routeur "matchait" déjà la route et ne tombait jamais dans le fallback. **Toutes les routes de fiche/détail ont dû passer d'un route-model-binding implicite (`{listing:slug}`) à une résolution manuelle** (`string $slug` + lookup + `redirectOrAbort()` si introuvable) — `ListingController::show`, `CinemaController::showMovie/showCinema`, et les méthodes `bySlug` d'Agenda/Actualités/Annonces qui utilisaient `firstOrFail()`. `Route::fallback()` reste en place pour les rares cas où la forme d'URL legacy diffère totalement (aucun exemple concret dans les 6 710 entrées migrées, mais utile pour des ajouts manuels futurs).
- **Sitemap** (`php artisan sitemap:generate`, `app/Console/Commands/GenerateSitemap.php`) : génère `public/sitemap.xml` en fichier statique (pas de recalcul par requête, contrairement au `SiteMapController` legacy sans cache — audit §4). Inclut catégories actives, fiches publiées, catégories/événements à venir de l'agenda, salles + films actuellement programmés, actualités publiées, annonces publiées. **Exclut volontairement** les 18k+ événements historiques expirés et l'essentiel des 17k+ films (seuls ceux avec une séance en cours) pour ne pas produire un sitemap disproportionné par rapport au contenu réellement pertinent. Testé contre les vraies données : **4 036 URLs** générées. Planifié quotidiennement (`routes/console.php`, `Schedule::command('sitemap:generate')->daily()`).
- **`robots.txt`** (`public/robots.txt`) : bloque `/admin` et `/track-click`, référence le sitemap. Aucun user-agent IA (GPTBot, ClaudeBot, PerplexityBot...) n'est exclu — le reste du site est délibérément ouvert au crawl, y compris IA (voir GEO/AI Search ci-dessous).
- **Maillage interne** (brief §13, ajouté le 25/08/2026) : chaque page de détail affiche désormais un bloc "contenu similaire" — `EventController::show()` (mêmes catégories, à venir), `CinemaController::showMovie()`/`showCinema()` (autres films à l'affiche / autres salles actives), `ClassifiedController::show()` (même catégorie). `ListingController::show()` et `NewsController` l'avaient déjà (Phases 6/9).
- **Gestion des contenus expirés / événements passés** (brief §13) : `MigrateEvents.php` posait `status=expired` une seule fois, au moment de la migration — rien ne maintenait cet état à jour depuis. Nouvelle commande `content:mark-expired` (planifiée quotidiennement 4h30, `routes/console.php`) qui fait passer `Event`/`Classified` de `published` à `expired` une fois leur date dépassée. **Ne protège PAS le public d'un affichage de contenu périmé** — c'était déjà géré par filtrage direct sur la date (`Event::scopeUpcoming()`, filtre `expires_at` de `ClassifiedController::renderIndex()`), indépendamment de `status` — sert uniquement à garder l'admin (filtres `EventResource`/`ClassifiedResource`) cohérent. Tests : `tests/Feature/MarkExpiredContentTest.php` (5 tests).
- **GEO/AI Search** (brief §13, "optimisation GEO/AI Search") : `GET /llms.txt` (`LlmsTxtController`) — convention émergente llmstxt.org, un point d'entrée texte résumant le site et ses sections principales pour les agents IA qui le privilégient à un crawl HTML complet. Contenu dynamique (pas un fichier statique comme sitemap.xml — coût négligeable, pas de régénération nécessaire), alimenté par `SiteSetting::current()`. Complémentaire, pas redondant, avec robots.txt (aucun blocage IA) et les données structurées Schema.org déjà posées sur chaque page. Le choix architectural Blade SSR (par opposition à une SPA côté client) sert aussi directement le GEO : tout le contenu est déjà lisible sans exécution JavaScript, ce qu'un agent IA/LLM (comme un moteur de recherche classique) préfère de loin à du contenu injecté en JS.
- **Non testé en PHPUnit délibérément** : `sitemap:generate` écrit un vrai fichier sous `public/` (chemin partagé, pas isolé par environnement de test) — l'exécuter dans un test écraserait le sitemap réel avec les données vides de la base de test SQLite. Vérifié uniquement manuellement contre les vraies données (ci-dessus) ; à revoir si un test automatisé est jugé nécessaire (ex. injecter un chemin de sortie configurable).
- Tests : `tests/Feature/RedirectsTest.php` (4 tests : redirection connue, redirection inactive ignorée, chemin inconnu en 404, fonctionnement sur les 4 domaines annuaire/agenda/cinéma/actualités).

### Sécurité (Phase 12, amorce)

Réaction directe aux failles catastrophiques constatées dans le legacy à l'audit (injection SQL systémique, `BOController` sans authentification, mots de passe non salés — voir §4) : chaque mesure ci-dessous a un équivalent legacy documenté comme défaillant.

- **En-têtes de sécurité globaux** (`App\Http\Middleware\SecurityHeaders`, appliqué à toutes les réponses via `bootstrap/app.php`) : `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` restrictive. Le legacy n'en posait aucun.
- **Injection SQL** : structurellement écartée — tout le code applicatif (hors commandes `migrate:*`, lecture seule sur `toulouseweb_old`) passe par Eloquent/Query Builder paramétré, jamais de concaténation SQL brute comme le faisait systématiquement le legacy (`CategoryController`, `BOController`, etc., voir §4).
- **Autorisation** : pas d'équivalent `BOController` (CRUD générique sans whitelist ni auth sur n'importe quelle table) — chaque ressource Filament est une classe PHP explicite, l'accès au panel exige un rôle (`User::canAccessPanel`), voir §13 Phase 4.
- **Mots de passe** : `Hash::make()` (bcrypt) natif Laravel partout, jamais de MD5/SHA1 non salé comme `t_user`/`t_toulousains` en legacy.
- **Uploads** : limites de taille (4 Mo) et type (image) explicites sur tous les champs Filament (`ListingResource`, `ClassifiedResource`, `EventResource`, `NewsResource`, `SliderResource`) — le legacy (`SharedController::uploadFile`) ne validait ni le nom de fichier ni le dossier cible (path traversal potentiel).
- **XSS** : tout contenu soumis par un visiteur (annonces, contact) passe par `e()` avant tout affichage (`nl2br(e(...))`) ; seul le contenu **saisi par un admin authentifié** via l'éditeur riche Filament (actualités) est affiché brut (`{!! !!}`), un choix assumé et documenté, pas un oubli.
- **Anti-spam** : honeypot sur les formulaires publics (annonces, contact) + limitation de débit (`throttle:5,1`) sur leurs routes `POST`.
- **Cookies de session** : `SESSION_SECURE_COOKIE` documenté comme obligatoire en production dans `.env.example` (HTTPS uniquement), `http_only`/`same_site=lax` déjà par défaut Laravel.
- **Pas de fuite d'information** : `.env.example` rappelle explicitement `APP_DEBUG=false` en production (sinon Laravel affiche les traces complètes, un problème documenté existant potentiellement aussi côté legacy).
- Tests : `tests/Feature/SecurityTest.php` (en-têtes présents sur pages publiques ET admin, échappement HTML du contenu utilisateur affiché, panel admin non accessible sans authentification).
- Vérifié en HTTP réel (en-têtes confirmés sur une vraie réponse serveur).

**Volontairement pas encore fait** : audit de dépendances (`composer audit`), Content-Security-Policy stricte (risque de casser Alpine/Vite sans réglage fin), limitation de débit sur `/admin/login` (à vérifier si le comportement par défaut de Filament suffit), scan de vulnérabilités automatisé, tests de charge/performance (Phase 12 complète), procédure de déploiement (Phase 14).

### Import des images disponibles dans `old/` (brief §16)

**⚠️ Correction d'audit majeure (2026-08-24)** : ce paragraphe affirmait auparavant que `old/` ne contenait que 48 fichiers image au total. C'était faux — cette première recherche n'avait exploré que la racine de `old/`, sans descendre dans `old/backEnd/public/`, qui contient à lui seul **plus de 33 000 fichiers image (~3,2 Go)**, organisés par domaine (`cine_film/`, `news/`, `article/` + `article/compressed/`, `agenda/`, `icone/`, `contacsites/`, `bonsplans/images/`...). Le client a signalé cette omission ; l'exploration complète confirme qu'une écrasante majorité des visuels de contenu (annuaire, films, actualités, agenda, sliders) est bien présente localement, contrairement à ce qui avait été conclu. Erreur reconnue et corrigée ici plutôt que masquée.

**Méthode** : chaque colonne image legacy (`t_article.image`, `t_carousel.image`, `t_news.img_path`, `t_cine_film.image`, `t_agendas.image`, `t_icone.image`, `t_contact_sites.image`, `t_sliders.img`) a été croisée avec le contenu réel de `old/backEnd/public/` via `App\Services\Migration\LegacyImageImporter` : résolution par nom de fichier exact, puis par nom de base sans extension (insensible à la casse) — le site servait des variantes `.webp` compressées dont le nom de base est identique à l'original mais l'extension diffère, d'où l'intérêt de cette seconde passe. Chaque commande `images:*` copie les fichiers retrouvés vers `storage/app/public/{domaine}/` et met à jour la colonne concernée (ou attache le fichier à une collection `Spatie\MediaLibrary` pour l'annuaire).

**Résultat, vérifié en base et en HTTP réel** :

| Domaine | Commande | Trouvés / total avec valeur | Détail |
|---|---|---|---|
| Sliders (`t_sliders.img`) | `images:sliders` | **132 / 135** | Recherche large sur tout `old/backEnd/public/` (aucun répertoire dédié, fichiers dispersés — retrouvés entre autres dans `agenda/`, `article/`) |
| Films/affiches (`t_cine_film.image`) | `images:movies` | **2 521 / 2 787** valeurs locales (6 703 autres déjà en URL AlloCiné absolue, inchangées) | `movies.poster`, jamais écrasé si déjà une URL absolue ou déjà résolu |
| Actualités (`t_news.img_path`) | `images:news` | **2 250 / 5 558** | Le reste n'a jamais été mis en cache dans ce dépôt de référence |
| Fiche annuaire, photo principale (`t_article.image`) | `images:listings` | **617 / 619** | Collection MediaLibrary `logo` sur `Listing` |
| Fiche annuaire, galerie (`t_carousel.image`, FK `id_article`) | `images:listings` | **1 172 / 1 204** | Collection MediaLibrary `gallery` — **`t_carousel` n'avait jamais été migré avant ce chantier** (plusieurs photos par fiche, fonctionnalité réelle jusque-là non exploitée) |
| Événements (`t_agendas.image`) | `images:events` | **897 / 968** valeurs locales (le reste : URLs externes déjà absolues, scraping tiers — lebikini.com, openagenda.com..., inchangées) | |
| Pictogrammes d'équipements (`t_icone.image`) | `images:amenities` | **19 / 19** | |
| Logos sites partenaires (`t_contact_sites.image`) | `images:partner-sites` | **8 / 8** | Nécessitait `migrate:partner-sites` au préalable — **`t_contact_sites` n'avait jamais été migré** (table `partner_sites` scaffoldée mais vide, oubli de l'audit initial comblé ici) |

Vues publiques mises à jour en conséquence pour exploiter ces données désormais réelles (elles ne l'étaient pas avant, la donnée étant absente) : `annuaire/show.blade.php` (photo principale en hero + galerie + `image` dans le JSON-LD LocalBusiness/Restaurant), `annuaire/index.blade.php`, `home.blade.php` (cartes annuaire avec vignette).

**Décision architecturale délibérée : les fichiers importés ne sont PAS commités dans git.** Le sous-ensemble retrouvé pèse plusieurs centaines de Mo — les commiter gonflerait durablement le dépôt (clones lents, pas de diff utile sur du binaire). Ces commandes `images:*` suivent donc exactement la même philosophie que les commandes `migrate:*` : ce sont des commandes **rejouables contre une vraie source de données**, jamais un instantané figé dans un commit. `storage/app/public/` reste couvert par le `.gitignore` par défaut de Laravel (à l'exception des 2 fichiers slider historiquement forcés en git lors d'un lot de travail antérieur, négligeables en taille). **Conséquence pour le déploiement (Phase 14, à documenter en détail)** : ces commandes doivent être rejouées sur l'environnement cible contre une copie de `old/backEnd/public/` (ou tout accès équivalent au stockage de l'ancien site), exactement comme `migrate:*` est rejouée contre une copie de `toulouseweb_old`.

**Bugs réels trouvés et corrigés pendant ce travail** :
- `Screening::$casts` déclarait `'date'` sans format explicite (`'date:Y-m-d'`) — sans lien avec les images, découvert en Phase 8, documenté §11.
- `ResolvesImageUrl::resolveImageUrl()` ne laissait pas passer les valeurs `data:` (URI base64) — constaté sur quelques lignes `t_cine_film.image` qui stockent directement une image encodée plutôt qu'un nom de fichier. Corrigé, testé (`ImageUrlResolutionTest`).
- `ImportMovieImages` (version initiale) excluait à tort tout film dont `poster` était déjà non-vide — hors la plupart des 2 644 films concernés avaient justement un `poster` non-vide mais **cassé** (nom de fichier brut, jamais résolu). Corrigé pour ne préserver que les URLs absolues ou déjà résolues.
- `t_contact_sites` (sites partenaires) et `t_carousel` (galerie annuaire) n'avaient jamais été migrés du tout (`partner_sites` scaffoldée mais vide ; pas de table de galerie). Comblé par `migrate:partner-sites` (nouvelle commande) et l'usage de la collection MediaLibrary `gallery` déjà prévue (mais jamais peuplée) sur `Listing`.

**Ce qui reste non récupérable ou non traité** :
- `bonsplans/images/` (1 156 fichiers, certains nommés `..._encadre_...`/`..._bon-plan_...`) : recherché exhaustivement dans toutes les colonnes image de `toulouseweb_old` (y compris `t_carousel`, `t_article`) sans trouver la moindre correspondance — ces fichiers sont **orphelins**, la table qui les référençait autrefois n'existe plus dans ce dump. Non importés (aucune fiche à laquelle les rattacher) ; à ré-examiner uniquement si vous disposez d'un ancien schéma ou d'une sauvegarde plus complète.
- ⚠️ **`agendas/` (792 fichiers) N'ÉTAIT PAS un doublon de `agenda/`** — cette conclusion, écrite ici initialement, était erronée : c'était un second dossier legacy distinct, source manquante d'environ 82 % des images d'événements. Corrigé le 06/09/2026 (audit de cutover prod, §22) — `ImportEventImages` indexe désormais les deux dossiers.
- Répertoires non exploités faute de correspondance claire en base (volumes marginaux, confirmés orphelins par l'audit §22) : `cinema/` (9, icônes de gabarit statique — `t_cine`/`cinemas` n'ont jamais eu de colonne image), `homepage/` (5), `location/` (1), `customAnnuaire/` (2), `agenda_categories/` (5, ne correspond à aucune valeur réelle de `t_agenda_categories.icon`), `contact/icones` + `contact/pub` (22) — non prioritaires, à investiguer seulement si un besoin précis se présente. `annonce/` (3 fichiers) n'est PLUS orphelin : couvert par `images:classifieds` depuis le 06/09/2026 (§22).
- Le reste des 40-75% de films/actualités/événements sans fichier local (voir tableau) n'a jamais été mis en cache dans ce dépôt de référence — récupérable uniquement via un accès direct au stockage de production.
- Qualité des données brutes non corrigée : quelques valeurs `t_cine_film.image` contiennent du texte de synopsis ou une URI base64 au lieu d'un nom de fichier (bug legacy, ignoré proprement sans planter) ; au moins un fichier recovré (`agenda/test9876.jpg`) pèse plus de 20 Mo (upload de test jamais optimisé) — l'optimisation/redimensionnement des images reste un futur sujet de performance (Phase 12), pas traité ici.

### Ce qui n'existe PAS encore

La proposition d'événement par le public (agenda). Le scraper cinéma AlloCiné existe (`scrape:cinema`, ci-dessus, 24 salles/27, fiches film + horaires précis) mais reste à vérifier en direct. Pas d'audit Search Console/logs pour les URLs legacy hors du périmètre couvert par la continuité de slug en base (voir §10) — `redirects:audit`/`missed_redirects` couvre désormais les 404 générées PAR ce dépôt en conditions réelles, mais pas un historique Search Console antérieur à sa mise en place. Cache applicatif, optimisation des requêtes N+1 à grande échelle et tests de charge (reste de la Phase 12), procédure de déploiement (Phase 14).

### Scraper agenda — investigation approfondie et implémentation (brief §6/§21)

**Round 1 (2026-08-24)** : contrairement au cinéma où `autoUpdateCinemaAllocine` était un vrai mécanisme fonctionnel (juste mal documenté), l'audit du code (`AgendaController.php`, `routes/api.php`, `Console/Kernel.php`) n'avait trouvé AUCUN scraper agenda fonctionnel :
- `t_agenda_scrapping` liste 18 sources (Zenith, Théâtre du Capitole, Stade Toulousain, TFC, Bikini, Odyssud, Théâtre Garonne...) avec une colonne `lien` du type `updateAgendaforZenith`, `updateAgendaRugby`, etc.
- `old/backEnd/routes/api.php` (lignes 203-221) déclare bien 18 routes vers ces noms de méthode — **mais `AgendaController.php` n'en contient AUCUNE** (15 méthodes au total, toutes du CRUD classique). Confirmé par recherche exhaustive dans tout `old/backEnd/app/`.
- Conclusion round 1 : ces 18 routes sont mortes, aucune implémentation de référence à reproduire — décision produit demandée avant de construire quoi que ce soit.

**Round 2 (2026-08-25, sur nouvelle demande client)** — investigation élargie à TOUT `old/` (pas seulement `backEnd/app/Http/Controllers/`) :
- `old/a_traiter/` et `old/backup/` : notes et fichiers `.env` de sauvegarde, rien de pertinent.
- **`AgendaController::formatData()` (route `GET agenda/import`) : une vraie méthode d'import existe**, lisant des tables `agenda`/`events` (sans préfixe `t_`) pour alimenter `t_agendas`/`t_agenda_cat` — mais ces deux tables **n'existent plus dans le dump `toulouseweb_old` actuel** (`SHOW TABLES LIKE 'agenda'` : vide). Conclusion : mécanisme d'import ponctuel (bootstrap depuis un système antérieur), pas un scraper actif — même famille que les scripts `dupliquer`/`dupliquer2` trouvés dans `CinemaController` (code de migration ponctuelle, pas de production courante).
- `old/client-app/server/` (le Nuxt SSR) : uniquement gestion des redirections 301, rien côté scraping.
- `SortiesController`/`SoireesController` : modules "sorties"/"soirées" utilisateur (proches de Rencontres), sans rapport avec le scraping agenda.
- **Découverte décisive : les données réelles parlent.** `t_agendas.lien_detail` (lien de détail d'un événement) contient, pour des lignes **datées de la saison 2026-2027** (donc alimentées EN PRODUCTION, après la date de cette copie du dépôt), de vraies URLs vers de vrais sites de salles :

  | Domaine source | Volume (événements valides à date) | Accessible depuis ce sandbox |
  |---|---|---|
  | `ardei-soft.com` (+ www.) | ~92 | ✅ (200) — mais contenu chargé en JS via une plateforme de billetterie propriétaire obfusquée (`/SenousritPGI?JAVOPP=...`) |
  | `leventdessignes.fr` | 49 | à re-vérifier (404 sur le chemin deviné, site non totalement exploré) |
  | `le-bijou.soticket.net` | 37 | ✅ (200), non exploré en détail |
  | `theatre-cite.com` | 32 | ✅ (200, redirige vers `/programmation`) |
  | `openagenda.com` | 12 | agrégateur tiers, lien déjà absolu (rien à scraper) |
  | `casinosbarriere.com`, `odyssud.com` | 4 chacun | non explorés |

  Conclusion round 2 : le MÉCANISME de scraping (le code) reste introuvable dans cette copie de `old/` — mais les VRAIS sites cibles, eux, sont identifiés avec certitude et, pour plusieurs, accessibles depuis cet environnement (contrairement à AlloCiné/Pathé-Gaumont, bloqués par pare-feu). Conformément à la consigne du client ("ajuste/optimise si du scraping existe déjà, sinon construire from scratch"), et faute de code à ajuster, **construction from scratch, mais informée par de vraies cibles vérifiées** plutôt que devinée à l'aveugle.

**Implémentation livrée : `TheatreDeLaCiteDriver`** (theatre-cite.com, 32 événements réels) — le candidat le plus fiable (site propre, rendu côté serveur, classes CSS stables et sémantiques) :
- Page de programmation (`/programmation`) : cartes `.programmation-grid__item--evenements`, titre (`.programmation-grid__item__title__inner`), image (`img.desktop-image[data-original]`), date en texte libre français (`.programmation-grid__item__date` + `.period-heure` pour l'heure).
- Page de détail (une par événement, pour le lien de réservation réel et le tarif) : lien "Réserver" (`.../billets?&seance=...`), ligne d'information libre (`.spectacle__informations__content__line`).
- Parsing de date français robuste (`19 septembre 2026` + `10:00`), sans dépendance à la locale système — table de correspondance mois FR → numéro, comme `AllocineDriver::safeParseDate`.
- Dédoublonnage par `external_ref` (dernier segment de l'URL de détail), rattachement à `Area` (slug `tnt-theatre-de-la-cite`, déjà migré) et `EventCategory` (slug `theatre`).
- **Vérifié en conditions réelles, pas seulement en test** : `php artisan scrape:events` exécuté contre le vrai site → **30 événements trouvés, 30 créés, 0 ignoré**, vérifié en base MySQL réelle (titres/dates/images/liens de réservation corrects, y compris les accents — un doute initial sur un encodage `Journ�es` s'est révélé être un artefact d'affichage du client `mysql` en ligne de commande, pas un vrai problème de stockage : les octets UTF-8 réels sont corrects, confirmé en HTTP réel sur `/agenda/rendez-vous-complicite` où "Complicité" s'affiche correctement).
- Tests : `tests/Feature/ScrapeEventsTest.php` (création avec la structure HTML réelle du site, mise à jour sans doublon, carte à date illisible ignorée, échec amont géré proprement, source inactive non exécutée).
- Commande `scrape:events` (nouvelle, architecture identique à `scrape:cinema`), planifiée quotidiennement à 5h30, seedée via `AgendaScraperSourcesSeeder`.

**Round 3 (2026-08-25, le client fournit le VRAI code legacy)** — le client a personnellement ajouté le vrai code source de production à `old/backEnd/app/Http/Controllers/AgendaController.php` (passé de 171 à 4820 lignes), et fourni la vraie liste des 12 tâches cron de production (`updateAgendafor{Salle}` sur `toulouseweb.com/backend/public/api/`) :  Zenith, Cite, CasinoBarriere, Garonne, Leventdessignes, Odyssud, Escale, GrandRond, Interprete, Metropole, Bijou, Ardei. Ce round remplace intégralement la stratégie de reverse-engineering à l'aveugle du Round 2 par une lecture exhaustive de ce vrai code, venue par venue — avec une correction importante :

> ⚠️ **Le constat du Round 2 sur `ardei-soft.com` ("plateforme obfusquée, effort substantiel") était FAUX.** Le vrai code legacy (`updateAgendaforEscale`/`updateAgendaforArdei`) montre un simple `file_get_contents()` sur `/{ville}/SenousritPGI?JAVOPP=GnAPIPlus&reqData={JSON}` — aucun JS à exécuter, l'API répond directement du JSON. Le blocage perçu (JS minifié `VEL-javi.js`) était une fausse piste : l'API sous-jacente n'a jamais nécessité ce JS. Corrigé et implémenté ci-dessous (`EscaleDriver`/`ArdeiDriver`, 90/90 événements importés en direct).

Pour chacune des 12 salles, le vrai code a été lu intégralement puis adapté à l'architecture `ScraperDriver` (résolution `Area`/`EventCategory` par `legacy_id` — voir plus bas — au lieu d'ids `t_areas`/`t_agenda_categories` codés en dur), **puis vérifié en conditions réelles** (`php artisan scrape:events --source={id}` contre le vrai site, pas seulement `Http::fake()`). Résultat de cette vérification live (25/08/2026) :

| Salle (cron legacy) | Driver | Source | Résultat live | Statut |
|---|---|---|---|---|
| Cite | `TheatreDeLaCiteDriver` | HTML theatre-cite.com | 30/30 (déjà en prod, Round 2) | ✅ |
| Zenith | `ZenithDriver` | API OpenAgenda | 94/94 créés | ✅ |
| Metropole | `MetropoleDriver` | API OpenAgenda | 300/300 créés (plafond API, voir limite ci-dessous) | ✅ |
| Garonne | `GaronneDriver` | HTML theatregaronne.com | 29/29 (0 ignoré après correctif) | ✅ |
| Leventdessignes | `LeventDesSignesDriver` | HTML leventdessignes.fr | 48 trouvés, 41 datables importés, 7 pages éditoriales ignorées (légitime) | ✅ |
| Odyssud | `OdyssudDriver` | HTML odyssud.com | 48/48 (0 ignoré après 2 correctifs) | ✅ |
| Escale | `EscaleDriver` | JSON ardei-soft.com/tournefeuille | 72/72 créés | ✅ |
| Ardei | `ArdeiDriver` | JSON ardei-soft.com/cornebarrieu | 18/18 créés | ✅ |
| Bijou | `BijouDriver` | JSON API le-bijou.soticket.net | 39/39 créés (jeton Bearer legacy toujours valide) | ✅ |
| GrandRond | `GrandRondDriver` | HTML grand-rond.org | 1 trouvé (le site lui-même n'a pas encore publié sa saison 2026-2027, "rendez-vous en septembre") | ✅ (comportement correct) |
| CasinoBarriere | `CasinoBarriereDriver` | HTML casinosbarriere.com | 133 trouvés, 133 ignorés | ⚠️ limite connue |
| Interprete | `InterpreteDriver` | HTML grandsinterpretes.fr | 0 trouvé | ❌ limite connue |

**Bugs legacy réels découverts et corrigés pendant la vérification live** (pas de simples ajustements de sélecteurs — de vraies erreurs de logique, dont certaines préexistaient probablement dans le code de production) :
- **Garonne/Leventdessignes — plage de dates à 2 nœuds sans mois sur le premier** : quand une date "du 07 au 15 octobre" est rendue par le site en 2 éléments (`"07"` puis `"15 Oct"`), le legacy traite chaque nœud comme une date complète indépendante → `$months['']` (clé vide) côté 1er nœud → date invalide. Corrigé : le mois du 2e nœud est réutilisé pour le 1er si celui-ci ne contient aucune lettre.
- **Translittération d'accents via `iconv('...//TRANSLIT...')`** : produit des apostrophes parasites sur ce serveur (`"Déc"` → `"D'ec"` au lieu de `"Dec"`), cassant la reconnaissance de mois abrégés accentués. Remplacé par une table de correspondance manuelle (`ParsesFrenchDates::ACCENT_MAP`), stable quel que soit l'environnement.
- **Odyssud — 3 `<span>` de date dont le 1er est vide** : le legacy suppose que 3 `<span>` = toujours une plage (jour début + "et" + jour+mois fin) ; le site laisse parfois le 1er `<span>` vide (pictogramme sans texte) quand il n'y a qu'UNE seule date → reconstruction absurde ("mois" sans jour). Corrigé : si le 1er `<span>` est vide, on traite comme une date unique.
- **Odyssud — absence de `<span>` imbriqué** : le site ne rend plus systématiquement le `<span>` que le legacy filtrait (`.duration-day span`) ; repli ajouté sur le texte direct de `.duration-day`.
- **OpenAgenda (Zenith/Metropole) — paramètres d'URL obsolètes** : le legacy appelle l'API avec `size=500`, qui renvoie désormais une erreur 400 ("size must not exceed 300", l'API a durci sa limite depuis l'écriture du legacy) — plafonné à 300. Idem pour le domaine d'image codé en dur (`https://images.openagenda.com/`), remplacé par le champ `image.base` réellement renvoyé par l'API (`https://img.openagenda.com/main/`).
- **Ardei-Soft — accolades/guillemets non encodés dans l'URL** : le legacy interpole le JSON `reqData` brut dans l'URL (`?reqData={"APIFunction":...}`) ; curl en CLI tolère ces caractères non conformes à la RFC 3986, mais le client HTTP Guzzle (utilisé par Laravel `Http::`) échoue silencieusement à parser l'URL. Corrigé avec `rawurlencode()`.

**Limites connues, documentées plutôt que masquées (consigne client)** :
- **`CasinoBarriereDriver`** : casinosbarriere.com a migré vers un front Nuxt3/Vue3 depuis l'écriture du legacy. Les blocs de catégorie (`.CsnNationalShowsPreviewCategory`) et les cartes spectacle (`.CsnCardShowPortrait`, nouveau sélecteur réel) existent toujours, MAIS leur `<a>` englobant n'a plus d'attribut `href` server-side — navigation 100% client-side (JS). Le scraper détecte donc bien les 133 spectacles (`found`) mais ne peut atteindre aucune fiche détail (`skipped`). Piste non creusée : le payload Nuxt `/nos-spectacles/_payload.json` contient probablement les données mais dans un format `devalue` (pas du JSON standard) nécessitant un désérialiseur dédié.
- **`InterpreteDriver`** : grandsinterpretes.com a changé de domaine (`.com` → `.fr`), de schéma d'URL de saison (`/saison/2023-2024/` → `/saison2026-2027/`) ET de CMS complet (thème WordPress "EventChamp"/"The Events Calendar" — plus aucune trace de `.concert-title`/`.fake-link`/`.taviraj.date`). Driver non fonctionnel (`found=0`) ; reconstruction complète des sélecteurs nécessaire contre le nouveau CMS, hors budget de cette phase.
- **`GrandRondDriver`** : fonctionnellement correct mais peu de contenu à date de vérification — le site annonce lui-même que sa saison 2026-2027 est "décalée" et sera publiée en détail début septembre.
- **`MetropoleDriver`/`ZenithDriver`** : l'API OpenAgenda plafonne désormais les réponses à 300 événements par requête (`aggsSizeLimit`/`size`) — au-delà, une pagination serait nécessaire (non implémentée), donc seuls les ~300 prochains événements de l'agenda "Toulouse Métropole" sont couverts par exécution (Zenith, avec 94 événements réels, n'atteint pas cette limite).

**Correspondance `legacy_id` → tables migrées** — chaque driver résout sa salle et sa/ses catégorie(s) via les colonnes `areas.legacy_id`/`event_categories.legacy_id` (PAS des slugs ou ids codés en dur), pour rester correct même si les tables migrées évoluent. Exemple vérifié : `id_area=3` (legacy, Théâtre de la Cité) → `Area::where('legacy_id', 3)` → id migré `2`, slug `tnt-theatre-de-la-cite` (confirme que `TheatreDeLaCiteDriver`, construit au Round 2 par déduction, pointait déjà sur la bonne salle). Deux helpers réutilisables portent cette logique : `Concerns\ResolvesCategory` (résolution par `legacy_id` + correspondance approximative de libellé pour les cas de catégorisation dynamique du legacy comme `getCategIdByLikeLib()`) et `Concerns\FetchesHttp`/`Concerns\ParsesFrenchDates` (réseau et dates FR, partagés par tous les nouveaux drivers). Deux bases abstraites factorisent les 2 familles de sources API JSON identifiées : `Concerns\AbstractOpenAgendaDriver` (Zenith, Metropole) et `Concerns\AbstractArdeiSoftDriver` (Escale, Ardei).

Chaque nouvelle source suit le même moule (`ScraperDriver`, une classe par site, ajoutée au seeder `AgendaScraperSourcesSeeder`) — architecture confirmée scalable à 12 sources réelles sans changement structurel.

### Scraper cinéma — vérification en direct (25/08/2026)

Précédemment documenté "non re-vérifié en direct, accès réseau bloqué depuis ce sandbox". Ce n'est plus le cas : allocine.fr répond désormais (200) depuis cet environnement (pathe.fr reste bloqué en 403, mais `AllocineDriver` ne dépend pas de ce domaine — voir son docblock, le vrai mécanisme legacy scrape l'API JSON interne d'AlloCiné, pas les sites des exploitants). Au passage, deux corrections de configuration dev :
- `ScraperSourcesSeeder` n'avait jamais été exécuté dans cet environnement (1 seule source cinéma en base, un reliquat manuel `PatheGaumontDriver` — classe supprimée depuis la correction d'audit du 2026-08-24, voir plus haut — donc en échec systématique). Exécuté : 25 vraies sources AlloCiné créées.
- La ligne reliquat (`ScraperSource` id legacy pointant vers la classe supprimée) a été nettoyée en base dev.

`php artisan scrape:cinema` exécuté contre les 25 vraies sources : **25/25 réussies, aucun échec**, 397 séances trouvées (16 nouveaux films créés, 381 séances de films déjà migrés backfillées avec de vrais horaires/liens de réservation — cohérent avec les 17 304 films déjà présents via `migrate:cinema`). Seule "Jean Marais" renvoie 0 résultat (pas d'échec — la salle n'a simplement aucune séance actuellement programmée sur AlloCiné).

### Proposition d'événement par le public (brief §6)

Gap identifié au §0 comblé : `EventController::create()`/`store()` (`GET`/`POST /agenda/proposer`), même modèle de modération STRICTE et non contournable que `ListingController`/`ClassifiedController` (`status`/`source` toujours forcés à `pending`/`user_submitted` côté serveur, jamais de valeur envoyée par le visiteur acceptée — testé explicitement, y compris tentative d'injection de `status=published`). Le formulaire admin (`EventResource`) gérait déjà le statut `pending` (badge, filtre) avant même cette phase — rien à ajouter côté admin.

Particularité par rapport aux annonces/annuaire : le lieu (`area_id`, FK) n'est pas choisi dans une liste déroulante — la table `areas` compte plusieurs milliers de lignes (import legacy brut, voir plus haut), impraticable en `<select>`. Le visiteur tape le nom du lieu ; `Area::firstOrCreate(['name' => ...])` réutilise une salle existante du même nom ou en crée une nouvelle à la volée — elle aussi implicitement soumise à la modération : tant que l'admin n'a pas validé l'événement, il reste `pending` et invisible publiquement, que le lieu référencé soit déjà connu ou tout neuf. Tests : `tests/Feature/PublicEventSubmissionTest.php` (6 tests — rendu du formulaire, statut/source forcés, honeypot, réutilisation de lieu existant, cohérence des dates).

### Recherche géographique — annuaire (brief §5)

Gap identifié au §0 : investigation confirme que la base legacy (`toulouseweb_old.t_article`) **n'a jamais stocké de coordonnées lat/lng structurées** — aucune colonne géo dans le schéma source (vérifié en direct le 25/08/2026, `SHOW COLUMNS`). Les colonnes `lat`/`lng` du schéma migré (`listings`) existent mais sont vides à 100% (2978/2978). Une vraie recherche "autour de moi"/par rayon nécessiterait de géocoder ~2978 adresses via un service externe (Google Maps Geocoding, Nominatim/OSM...) — décision produit (fournisseur, budget/clé API le cas échéant) hors de ce qui peut être tranché unilatéralement ici.

En attendant cette décision, un filtre par VILLE est livré (`?city=` sur `/annuaire`) :
- `LegacyCleaner::postalAndCity()` (nouveau) extrait code postal + ville depuis `t_article.adresse` (texte libre, souvent truffé de HTML/liens/texte marketing côté legacy) via une regex sur le format français standard "{...} {5 chiffres} {Ville}" en fin de chaîne, après suppression du HTML. Casse normalisée (le legacy mélange `COLOMIERS`/`Colomiers`/`Plaisance du touch`/`Plaisance-du-touch`...).
- Best-effort assumé et documenté : **1155/2978 fiches (~39%)** obtiennent une ville exploitable après ré-exécution de `migrate:listings` (idempotente) contre la vraie base ; le reste des adresses ne se termine pas par un format reconnaissable (URLs, texte générique, adresses sans code postal, formats étrangers) — laissé `null` plutôt que deviné.
- `ListingController` liste les 30 villes les plus représentées (parmi les fiches publiées) pour peupler le filtre ; `tests/Unit/LegacyCleanerTest.php` verrouille le comportement du parseur (cas positifs et négatifs réels observés en base) et `tests/Feature/PublicContentPagesTest.php::test_annuaire_city_filter` verrouille le filtre bout en bout.

### Performance — audit des requêtes réelles (brief §12, 25/08/2026)

Audit des index existants (`SHOW INDEX`) contre les WHERE/ORDER BY/GROUP BY réellement exécutés par les contrôleurs/widgets, plutôt qu'une passe générique. Couverture déjà bonne : `listings`/`events`/`classifieds`/`news` ont chacun un index composite `(status, ...)` posé dès la migration initiale, `redirects`/`missed_redirects` sont indexés sur leur clé de lookup (`from_path`/`path`, hot path — évalué à chaque requête non matchée par les routes), N+1 déjà globalement évités (`->with(...)` posé sur toutes les listes avec relations : `Event::with(['area','categories'])`, `Listing::with('categories')`, `Classified::with('category')`...).

Deux trous réels trouvés et corrigés (migration `2026_08_25_110000_add_performance_indexes.php`) :
- **`listings.city`** : filtré par le nouveau `?city=` (recherche géographique, voir plus haut), sans index.
- **`click_events.created_at`** : `ClickTrackingService::totalCount()`/`totalsByType()`/`topEntities()` (widgets `ClicksOverview`/`ClicksByTypeChart`/`TopClickedEntities`, tous `$isLazy = false` — rendus immédiatement) filtrent **uniquement** par plage `created_at`, sans `entity_type`. L'index composite existant `(entity_type, entity_id, created_at)` ne peut pas servir ces requêtes (colonne de tri/range en 3e position, pas en tête) — sur la plus grosse table de la base (**2,78M lignes**, l'historique de clics migré), ces 3 requêtes tournaient en **full scan à chaque chargement du dashboard admin**. `EXPLAIN` avant/après : `type: ALL` (scan complet) → `type: range` + `Using index` (index-covering, ~92k lignes lues sur 2,78M pour une fenêtre de 30 jours) après ajout de l'index `(created_at, entity_type, entity_id)`.

Pas de cache applicatif ajouté à ce stade : les tables de référence interrogées à chaque page (catégories, zones...) sont petites (quelques dizaines de lignes, lookups déjà indexés) — mise en cache jugée prématurée (complexité + risque de péremption pour un gain non mesurable à ce volume). À reconsidérer si le volume de trafic réel révèle un besoin (ex. cache court sur les agrégations homepage).

---

## 14. Déploiement (brief §26/Phase 14)

Checklist opérationnelle complète : `README.md` § Déploiement (procédure copier-coller). Cette section documente le RAISONNEMENT derrière les choix — aucun déploiement réel n'a été effectué depuis cet environnement de développement (pas d'accès à un serveur de production/cPanel), la procédure est écrite pour être suivie telle quelle par qui a cet accès.

### Pourquoi un seul cron (pas de worker de queue permanent)

Le brief cible un hébergement type cPanel/mutualisé (cohérent avec le legacy, dont les crons étaient de simples `wget` — voir la liste de tâches cron réelle fournie par le client pour l'agenda, §13). Sur ce type d'hébergement, un processus `php artisan queue:work` permanent (supervisé par Supervisor/systemd) n'est généralement PAS disponible. Solution retenue (`routes/console.php`) : `Schedule::command('queue:work --stop-when-empty')->everyMinute()` — le scheduler Laravel (lui-même déclenché par la SEULE ligne de cron serveur requise, `* * * * * php artisan schedule:run`) lance un worker qui traite tout ce qu'il y a dans la file puis s'arrête proprement (`--stop-when-empty`), plutôt que de tourner indéfiniment. Latence de traitement de queue de l'ordre de la minute — largement suffisant ici (les jobs de cette application sont des tâches différées non urgentes, pas du temps réel).

### Pourquoi `APP_DEBUG=false` est non négociable

L'audit du legacy (§4) a trouvé des messages d'erreur PHP bruts exposés au public (stack traces, chemins serveur). `APP_DEBUG=true` en production reproduirait exactement cette faille côté Laravel (pages d'erreur Whoops complètes, y compris variables d'environnement). Documenté dans `.env.example` en tête de fichier pour que l'oubli soit difficile.

### Ordre des caches au déploiement

`config:cache` DOIT être exécuté après que `.env` soit définitivement configuré (il "fige" `.env` dans un fichier compilé — toute modification de `.env` après un `config:cache` sans le regénérer est silencieusement ignorée, piège classique Laravel). D'où l'ordre dans la procédure README : `.env` → `migrate` → caches, jamais l'inverse.

### Migrations : sûres pour un rollback de code

Toutes les migrations de ce projet sont additives (nouvelles tables/colonnes/index — voir par exemple `2026_08_25_110000_add_performance_indexes.php`, §12) ou correctives non-destructives (`2026_08_24_090500_drop_screenings_unique_constraint.php` retire une contrainte unique trop stricte découverte en cours de route, sans perte de données). Aucune migration ne supprime de colonne contenant des données réelles. Conséquence pratique : un rollback de CODE (revenir à un commit précédent) reste compatible avec un schéma DB plus récent dans l'immense majorité des cas — la checklist README ne demande donc pas systématiquement un rollback de schéma symétrique.

### Ce qui reste hors de portée de ce dépôt

- Provisioning serveur (PHP/MySQL/certificat SSL) — dépend de l'hébergeur choisi, non tranché ici.
- Sauvegardes base de données — responsabilité hébergeur/infra, pas applicative.
- Un vrai service de géocodage pour la recherche géographique par rayon (brief §5, voir §13) — décision produit (fournisseur, budget/clé API) à trancher par le client.
- Décodage du payload Nuxt de casinosbarriere.com et reconstruction complète du driver Les Grands Interprètes (nouveau CMS) — voir §13, limites connues du scraper agenda.

### Retours client sur l'admin et le front (26/08/2026)

Six demandes ponctuelles, traitées ensemble :

- **Logo header pas assez visible** : correction du commit précédent — le fond `bg-[#CC0000]` (classe Tailwind arbitraire) avait été ajouté SANS relancer `npm run build`, donc absent du CSS compilé réellement servi (`public/build/manifest.json` existait déjà, donc Laravel sert les assets compilés, pas le serveur de dev Vite). Un `style="background-color:#CC0000"` inline est ajouté en complément (garantit la couleur même si un futur changement de classe oublie à nouveau le rebuild), et `npm run build` relancé. **Leçon retenue : après TOUT changement de classe Tailwind, relancer `npm run build`** — sinon le changement n'a aucun effet visible tant que le cache de build n'est pas régénéré.
- **Icônes en file upload / glisser-déposer** (Amenity, Category, EventCategory — "comme la gestion des sliders") : les 3 champs `icon` (`TextInput` texte libre jusqu'ici) passent en `FileUpload::make('icon')->image()` (config identique à `SliderResource::make('image')`, Filament gère nativement le glisser-déposer). `Category`/`EventCategory` n'avaient pas d'accesseur `icon_url` (`ResolvesImageUrl`) contrairement à `Amenity` — ajouté pour cohérence (aucun affichage public de ces icônes n'existe encore côté front, seulement l'admin).
- **Retour sur le listing après sauvegarde + indicateur de chargement** : vérifié dans le code source Filament (`vendor/filament/filament/src/Resources/Pages/{Create,Edit}Record.php`) que NI `CreateRecord` (redirige vers `view` puis `edit`, jamais l'index tant qu'aucune de ces pages n'existe) NI `EditRecord` (`getRedirectUrl()` retourne `null` par défaut, reste sur la page) ne le font par défaut. Nouveau trait `App\Filament\Concerns\RedirectsToIndexAfterSave` (`getRedirectUrl()` → URL de l'index de la ressource), appliqué aux **40 pages Create/Edit des 20 ressources**, sans exception. L'indicateur de chargement, lui, est déjà natif à Filament (`wire:loading` Livewire sur tout bouton d'action) — rien à coder. Tests : `tests/Feature/AdminSaveBehaviorTest.php` (AmenityResource comme cas représentatif — le trait étant partagé, dupliquer le test sur les 20 ressources serait redondant ; `AdminPanelSmokeTest` couvre déjà que les 20 continuent de fonctionner).
- **Espace mort entre "Annuaire" et son sous-menu** : le sous-menu utilisait `mt-1` (margin externe) pour le décalage visuel sous le bouton — cette marge n'appartient ni au bouton ni au sous-menu, donc `@mouseleave` sur le conteneur parent se déclenchait dès que la souris traversait cet espace, fermant le menu avant qu'il soit atteignable. Corrigé en déplaçant le décalage en `pt-1` (padding) À L'INTÉRIEUR d'un conteneur positionné juste sous le bouton (`top-full`) — le padding fait partie de la boîte de cet élément, donc le survol y reste "dans" un descendant du parent, pas de trou.
- **`target="_blank"` sur tous les liens externes** : déjà en place pour les sliders/réseaux sociaux/sites partenaires/site web annuaire (référence). Deux vrais oublis trouvés et corrigés : le lien de réservation d'un événement (`agenda/show.blade.php`, `Event::booking_url`) et le bouton "Réserver" d'une fiche annuaire (`annuaire/show.blade.php`, `Listing::reservation_url`). Audit complet des `<a href>`/`<x-ui.button>` du projet fait pour ne rien manquer — le reste pointe soit vers des routes internes (pas de `target="_blank"` à ajouter), soit n'est pas encore rendu comme lien cliquable (`ScreeningTime::booking_url`, `Listing::click_collect_url` : présents en base, scrapés/saisissables, mais aucune vue ne les affiche encore comme lien — hors scope de cette demande, à traiter si un besoin réel est signalé). Tests dédiés dans `tests/Feature/PublicContentPagesTest.php`.

Suite complète : 161 tests / 448 assertions, tous verts.

### Icône de catégorie et lightbox photos annuaire (27/08/2026, demande client)

- **Icônes de catégorie sur la homepage** (`home.blade.php`, section "Catégories populaires") : utilise désormais `$category->icon_url` quand une icône a été uploadée dans l'admin (`CategoryResource`, voir plus haut), avec repli sur le SVG générique par défaut sinon — auparavant la même icône générique s'affichait pour TOUTES les catégories, sans distinction.
- **Lightbox photos annuaire** (`annuaire/show.blade.php`, section "Photos") : cliquer une miniature ouvrait auparavant la photo dans un nouvel onglet (`target="_blank"`) — remplacé par un aperçu grand format en overlay (Alpine.js, cohérent avec le reste du site — pas de nouvelle dépendance JS), navigation chevron gauche/droite entre toutes les photos de la galerie, fermeture par bouton dédié ou clic sur le fond de l'overlay, navigation clavier (flèches, Échap). Tableau des URLs de photos injecté via `@js()` (échappement HTML sûr pour un attribut Alpine `x-data`).

Tests : `tests/Feature/HomepageTest.php::test_homepage_category_uses_admin_icon_when_set`, `tests/Feature/PublicContentPagesTest.php::test_annuaire_show_gallery_renders_lightbox_with_all_photos` (upload de vraies images factices via `Storage::fake('public')` + `UploadedFile::fake()`, pas une simple assertion de texte).

Rappel (voir section précédente) : `npm run build` relancé après ces changements de classes Tailwind (`max-h-[85vh]`, `max-w-[90vw]`, `bg-white/10`...), vérifié présent dans le CSS compilé avant de conclure.

### Retours client sur l'admin (01/09/2026)

- **Slugs auto-générés partout** : `AreaResource`, `CinemaResource`, `ClassifiedCategoryResource`, `MovieResource`, `NewsCategoryResource` n'avaient pas le pattern déjà utilisé ailleurs (`Category`/`Event`/`Listing`/`News`/`Page`/`Classified`/`EventCategory` : `->live(onBlur: true)->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state)))` sur le champ nom/titre) — appliqué aux 5 manquants pour cohérence totale. Le slug reste modifiable manuellement après génération automatique (pas de verrou).
- **Tri croissant/décroissant sur toutes les colonnes de tableau, date de création visible par défaut** : audit systématique des 21 ressources — `created_at` était présent partout mais caché par défaut (`toggleable(isToggledHiddenByDefault: true)`), retiré (`toggleable()` simple : reste masquable manuellement, juste visible par défaut). Colonnes texte sans `->sortable()` corrigées (recherche/tri ne sont pas la même chose côté Filament — `->searchable()` seul ne rend PAS triable). Cas particuliers vérifiés par un test dédié plutôt que supposés fonctionnels (`tests/Feature/AdminTableSortingTest.php`) : tri sur une colonne relationnelle `belongsTo` (`category.name`), tri sur un agrégat `->counts('users')` (RoleResource) — les deux fonctionnent, Filament les gère nativement. Tri non ajouté sur les colonnes relationnelles `belongsToMany` (`categories.name`, `roles.name`) : trier une liste à plusieurs valeurs par ligne n'a pas de sens univoque, laissé volontairement de côté plutôt que forcé.
- **"Référence externe (dédup scraper)"** (`EventResource`, champ `external_ref`) : identifiant unique côté site source (ex. dernier segment de l'URL de la fiche événement) utilisé par les scrapers agenda (`scrape:events`) pour reconnaître un événement déjà importé et le mettre à jour plutôt que le dupliquer à chaque exécution (voir `TheatreDeLaCiteDriver` et les 11 autres drivers, §13 plus haut) — sans objet pour un événement saisi à la main, où le champ reste vide. Un texte d'aide a été ajouté directement dans le formulaire admin pour que la question ne se repose plus.
- **"Le mois précédent du calendrier ne fonctionne pas"** (`/agenda?view=calendar`) : investigation approfondie (navigation directe par URL sur plusieurs mois consécutifs, inspection du HTML généré, vérification des en-têtes de cache, horloge serveur) — **aucun défaut fonctionnel reproduit** : le calcul `subMonthNoOverflow()`/`addMonthNoOverflow()` et la construction d'URL (`fullUrlWithQuery(['month' => ..., 'date' => null])`, qui supprime bien `date` du querystring — `http_build_query` omet les valeurs `null`) se sont révélés corrects dans tous les cas testés, y compris 2 clics "précédent" consécutifs. Piste identifiée : l'horloge système de cet environnement de développement accusait un décalage de quelques heures par rapport à la date de référence au moment du test (confirmé `date -u` vs `php -r 'echo gmdate(...)'`), ce qui peut avoir donné l'impression d'un mois "faux" sans être un bug de code. Comportement verrouillé par un test déterministe à date figée (`tests/Feature/PublicContentPagesTest.php::test_agenda_calendar_previous_month_navigation`) pour détecter une vraie régression future — à rouvrir si le problème persiste, avec des détails de reproduction plus précis (navigateur, la page ne change pas du tout vs affiche le mauvais mois).

Suite complète : 168 tests / 476 assertions, tous verts (`AdminTableSortingTest.php` : 4 tests ; `test_agenda_calendar_previous_month_navigation` dans `PublicContentPagesTest.php`).

### Bouton "Scraper" manuel par salle (01/09/2026, demande client)

`CinemaResource` (listing admin `/admin/cinemas`) : bouton d'action par ligne qui lance immédiatement le scraper AlloCiné de CETTE salle (pas besoin d'attendre le cron quotidien 5h). Colonne "Dernier scraping" ajoutée en complément (relatif, ex. "il y a 2 heures").

- **Orchestration** : extraite dans `App\Services\Scraping\ScraperRunner` (cycle de vie `ScraperRun`, `last_run_at`/`last_status`) — jusqu'ici dupliquée à l'identique dans `ScrapeCinema` ET `ScrapeEvents`. Les deux commandes ET ce bouton appellent désormais le même service : un lancement manuel depuis l'admin produit exactement le même suivi (`scraper_runs`) qu'un lancement cron, pas un mécanisme parallèle divergent.
- **Résolution de la source** : `ScraperSource::where('type','cinema')->where('config->cinema_id', $cinema->id)` (requête JSON native MySQL/Eloquent) — bouton masqué (`->visible()`) pour les 3 salles sans source (UGC Toulouse, Le Mermoz, Espace des Nouveautés, voir `ScraperSourcesSeeder`).
- **Loader** : natif à Filament (état de chargement Livewire du bouton pendant l'exécution PHP synchrone) — aucun code supplémentaire nécessaire, comme déjà noté pour les boutons de sauvegarde.
- **Résultat** : notification Filament (succès avec le détail trouvés/créés/mis à jour/ignorés, ou échec avec le message d'erreur) — pas de rechargement de page nécessaire pour voir le résultat.
- Tests : `tests/Feature/CinemaScrapeButtonTest.php` (le scraping ne cible QUE la salle cliquée — vérifié par une assertion négative sur l'appel réseau de l'autre salle —, bouton masqué sans source, notification d'échec propre en cas d'erreur upstream).

### Bug réel trouvé et corrigé — aucune séance affichée malgré un scraping réussi (01/09/2026)

Signalé par le client avec une capture de la vraie prod (`toulouseweb.com/cinema/cgr-blagnac`, séances réelles visibles ce jour) contre le comportement local : scraping lancé manuellement pour CGR Blagnac (25 films trouvés, 2 créés, 23 mis à jour — un vrai succès, confirmé par `ScraperRun`), mais **zéro séance affichée** sur `/cinema/salles/cgr-blagnac` en local.

**Cause identifiée** (`CinemaController::currentlyValid()`) : `screenings.start_date`/`end_date` sont des colonnes `DATE` pures, pas `DATETIME` (migration `adjust_cinema_schedule_columns` — un choix déjà pris en connaissance de cause pour dédoublonner par semaine de programmation, voir `AllocineDriver::currentProgrammingWeek()`). Le filtre comparait `end_date >= now()` : MySQL normalise `end_date` à minuit (`'2026-09-01 00:00:00'`) mais `now()` porte l'heure complète (`'2026-09-01 19:13:54'`) — dès la première seconde après minuit, le DERNIER jour de la fenêtre de programmation (typiquement "aujourd'hui", vu que le cron tourne chaque matin) était donc déjà exclu. **En pratique, quasi INSTANTANÉMENT après chaque scraping.**

**Vérification en direct contre la vraie base MySQL** (pas seulement en théorie) : requête reproduisant le bug → 0 séance "actuellement valide" pour CGR Blagnac malgré 2 605 lignes `screenings`/44 874 `screening_times` réellement en base ; même requête avec le correctif → 29 séances valides, confirmées visibles sur `/cinema/salles/cgr-blagnac` et `/cinema` en HTTP réel.

**Fix** : comparer à une chaîne `'Y-m-d'` nue (`now()->toDateString()`), pas un objet `Carbon`/une chaîne datetime complète — un `Carbon` lié en paramètre de requête se sérialise en `'Y-m-d H:i:s'`, que MySQL coerce silencieusement (colonne `DATE`, d'où le bug resté invisible lors d'un test manuel superficiel côté MySQL) mais que SQLite (moteur de test) compare en texte BRUT (`'2026-09-01' < '2026-09-01 00:00:00'` lexicographiquement) — une chaîne date nue élimine l'ambiguïté sur les deux moteurs, et confirmé par confrontation avec le vrai `old/backEnd/.../CinemaController.php` legacy : celui-ci compare TOUJOURS des chaînes `'Y-m-d'` explicites (`$datedeb`/`$datefin`), jamais `NOW()` — la refonte s'aligne donc aussi sur ce que faisait réellement le legacy.

**Portée du bug** : touchait TOUTES les salles (25 sources actives), pas seulement CGR Blagnac — `currentlyValid()` est le filtre partagé par `/cinema` (index), `/cinema/films/{slug}` (séances par film) et `/cinema/salles/{slug}` (séances par salle). Recherche exhaustive des comparaisons `now()` dans le reste du code (`ClassifiedController`, `Event`, `Slider`) : aucune autre colonne `DATE` pure comparée à un `now()` complet — les autres (`expires_at`, `start_date`/`end_date` d'Event, `starts_at`/`ends_at`) sont des colonnes `datetime`/`timestamp`, non affectées par ce bug précis.

Test de régression : `tests/Feature/PublicContentPagesTest.php::test_cinema_screening_ending_today_remains_visible_all_day` (date figée en fin de journée, 23h, pour reproduire exactement le scénario qui plantait — sans date figée le bug ne se manifeste pas forcément selon l'heure d'exécution du test).

### Horaires cliquables vers la réservation — "2e scraping" legacy (01/09/2026, demande client)

Demande client : *"il y a une deuxième scraping des cinémas pour /old/ qui permet de rendre les heures cliquables et qui envoi vers le site original du scraping avec le bon horaire et film pour une réservation. Il faut remettre en place cela."*

**Analyse du mécanisme legacy** (`old/backEnd/app/Http/Controllers/CinemaController.php`, ~lignes 1466-1745) : `autoUpdateCinemaAllocineLiens`/`autoUpdateCinemaAllocineLiens2` sont un DEUXIÈME passage, différé, qui rejoue l'API AlloCiné après le scraping principal pour backfiller `lien_resa` (URL de réservation) sur `t_cine_proj_heures`, via une table de staging `t_scrapping_tmp` traitée par lots de 50. Sa logique de sélection d'URL : parmi `showtimes[].data.ticketing[]`, ne garder que les entrées `provider == "default"` (le vrai site de la salle, PAS `provider == "relay"` qui est un agrégateur de redirection AlloCiné), prendre `urls[0]`.

**Vérification** : cette logique de sélection est déjà répliquée EXACTEMENT, en un seul passage (pas de staging séparé), par `App\Services\Scraping\Cinema\AllocineDriver::extractBookingUrl()` — code déjà existant, non modifié ici, avec un docblock qui documente cette correspondance. Confirmé via `php artisan tinker` sur la vraie base MySQL de dev : les 44 874 lignes `screening_times` de CGR Blagnac (cinema_id=2) ont TOUTES `booking_url` renseigné (couverture 100 %). **Donc aucun bug côté scraper/backend** — le mécanisme "2e scraping" du legacy est déjà couvert, en mieux (un seul passage, pas de staging table à nettoyer).

**Le vrai écart identifié** : `resources/views/cinema/movie.blade.php` et `resources/views/cinema/salle.blade.php` affichaient chaque horaire comme un `<span>` texte simple — jamais cliquable, `booking_url` calculé et stocké en base mais jamais rendu. C'est ça qui manquait par rapport à la prod/au legacy.

**Fix appliqué** (les deux vues, boucle `@foreach ($screening->times as $time)`) : si `$time->booking_url` est renseigné, rendre un `<a href="{{ $time->booking_url }}" target="_blank" rel="noopener" data-track="screening_time:{id}:cinema_booking_click">` (convention `target="_blank"` déjà établie pour tous les liens externes) ; sinon conserver le `<span>` non cliquable d'origine (cas d'un horaire sans lien "default" retourné par AlloCiné pour cette séance précise — rare mais réel, pas une erreur).

Vérifié en direct : `curl http://localhost:8000/cinema/salles/cgr-blagnac` → 368 horaires avec `data-track="...cinema_booking_click"`, liens réels vers `achat.cgrcinemas.fr` etc. (`npm run build` rejoué pour les classes Tailwind `decoration-dotted`/`underline-offset-2`).

Test de régression : `tests/Feature/PublicContentPagesTest.php::test_cinema_screening_time_with_booking_url_is_clickable` — vérifie qu'un horaire AVEC `booking_url` produit un `<a href>` cliquable (attributs `target="_blank"`/`rel="noopener"`/`data-track` présents) sur `/cinema/films/{slug}` ET `/cinema/salles/{slug}`, et qu'un horaire SANS `booking_url` reste un `<span>` (pas de `data-track` pour son id).

### ⚠️ Bug réel trouvé et corrigé — jour affiché décalé d'un jour par rapport au vrai lien de réservation (02/09/2026, demande client)

Signalé par le client juste après la mise en place des liens cliquables ci-dessus : *"un petit souci de cohérence de lien par heure dans le front (ou dans le scraping) car les séances du jour J sur le front de la refonte est J+1 dans le site original destinataire du scraping."*

**Cause identifiée** : `screening_times.weekday` (0-6) suit STRICTEMENT la convention du legacy — confirmé en relisant `old/backEnd/app/Http/Controllers/CinemaController.php` : `$jour = $date->format('w')` (PHP `date('w')` = **0 Dimanche … 6 Samedi**), et la requête SQL historique de `getFilmsByCineSlug` mappe explicitement `jour = 0 as sunday`, `jour = 1 as monday`, …, `jour = 6 as saturday`. Cette même échelle (Carbon `->dayOfWeek`, identique à PHP `date('w')`) est ce que stocke `AllocineDriver::syncShowtimes()`, et c'est aussi ce qu'utilise, correctement, `ScreeningsRelationManager::WEEKDAYS` dans l'admin (`0 => 'Dimanche', 1 => 'Lundi', …`, avec un commentaire qui le documente explicitement).

Mais les deux vues PUBLIQUES (`resources/views/cinema/movie.blade.php` et `cinema/salle.blade.php`) utilisaient un tableau `['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche']` indexé 0-6 — une convention Lundi=0 jamais confirmée (l'ancien commentaire du code le qualifiait lui-même d'"hypothèse à confirmer"). Résultat : chaque horaire était affiché avec le libellé du jour SUIVANT celui réellement scrapé (un horaire réellement scrapé un dimanche — `weekday=0`, `booking_url` pointant vers le vrai lien du dimanche sur le site d'origine — s'affichait "Lundi" sur notre front). Le lien de réservation lui-même était toujours correct (il pointe vers le jour réellement scrapé, voir section précédente) : c'est uniquement le LIBELLÉ du jour affiché à côté qui était incohérent avec la vraie date du lien — d'où l'impression, en cliquant, d'atterrir sur "le jour suivant" par rapport à ce qui était affiché.

**Fix** : alignement des deux vues publiques sur la convention unique, confirmée par le legacy et déjà utilisée côté admin : `$weekdays = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi']`. Aucun changement côté scraper/base de données — la donnée stockée (`weekday`, `booking_url`) était déjà correcte, seul l'affichage du libellé était fautif.

Test de régression : `tests/Feature/PublicContentPagesTest.php::test_cinema_screening_time_weekday_label_matches_legacy_convention` — un horaire `weekday=0` doit afficher "Dimanche" (jamais "Lundi") et `weekday=1` doit afficher "Lundi" (jamais "Mardi"), sur `/cinema/films/{slug}` ET `/cinema/salles/{slug}`.

### Actualités-événements : nouveaux champs "informations pratiques" (03/09/2026, demande client)

Demande client : une actualité peut décrire un vrai événement (brocante, salon, animation...) et a besoin de ses propres dates de validité et informations pratiques, distinctes de la date de publication de l'ARTICLE.

**Champs ajoutés** (migration `add_event_fields_to_news_table`, `News` model) : `start_date`/`end_date` (colonnes `date` pures — demande explicite "juste les dates et non l'heure"), `schedule` (horaire, texte libre — ne pas confondre avec `events.schedule` qui est un JSON structuré, même nom de colonne mais sémantique différente entre les deux modèles), `address`, `price` (texte libre, comme `events.price`), `phone`, `email`, `website`, `youtube_url`.

**Visibilité front** (`News::scopePublished()`) : un article dont `end_date` est dépassée n'apparaît plus sur le site public (`/actualites`, `/actualites/{slug}`, miniatures homepage), quel que soit son statut admin — un article sans `end_date` (actu classique, pas d'événement) reste toujours visible normalement. Comparaison en chaîne `Y-m-d` nue (`now()->toDateString()`), **jamais** un `now()`/objet `Carbon` complet contre cette colonne `date` pure — piège déjà rencontré et documenté sur `CinemaController::currentlyValid()` (§ ci-dessus) : un test dédié (`test_news_ending_today_remains_visible_all_day`) verrouille qu'un événement se terminant aujourd'hui reste visible toute la journée.

**Affichage** (`actualites/show.blade.php`) : chaque champ n'apparaît dans la fiche détaillée que s'il a une valeur (`@if` individuel par champ, pattern déjà utilisé sur `agenda/show.blade.php`/`annuaire/show.blade.php`) — bloc "informations pratiques" (date, horaire, lieu, tarif, téléphone en `tel:`, email en `mailto:`, site web en `target="_blank"` avec `data-track`), puis un lecteur YouTube responsive (`<iframe>` 16:9) si `youtube_url` est renseigné. `News::youtubeEmbedUrl()` extrait l'identifiant de vidéo depuis plusieurs formats d'URL (`watch?v=`, `youtu.be/`, `/embed/`, `/shorts/`) par regex, et retourne `null` (pas d'erreur) si le lien saisi en admin est mal formé. JSON-LD schema.org `Event` ajouté en complément du `NewsArticle` existant, uniquement si `start_date` est renseignée.

**Miniature homepage** (`home.blade.php`) : affiche désormais `$news->event_date_range` (accesseur du modèle : "01 sept. 2026" ou "01 sept. 2026 → 15 sept. 2026" si les deux dates diffèrent) à la place de la date de publication, avec repli sur `published_at` si l'article n'a pas de dates d'événement (actu classique). Changement volontairement limité à la home (demande explicite du client) — `actualites/index.blade.php` garde `published_at` en meta.

**Admin** (`NewsResource`) : nouveaux champs regroupés dans une section repliable "Informations de l'événement", avec validation Filament (`->url()` sur site web/YouTube, `->tel()`/`->email()`, `->afterOrEqual('start_date')` sur la date de fin) et un texte d'aide rappelant que l'article disparaît du site public une fois la date de fin dépassée.

Tests : `tests/Feature/PublicFormsAndNewsTest.php` (visibilité selon `end_date`, rendu conditionnel de chaque champ, lien YouTube converti en iframe), `tests/Feature/HomepageTest.php::test_homepage_news_card_shows_event_date_range_when_set`, `tests/Feature/NewsResourceEventFieldsTest.php` (saisie/validation/édition des champs depuis l'admin Filament).

**Suppression de la limite de longueur sur `website`/`youtube_url`** (04/09/2026, demande client sur `/admin/news/create` : *"ne pas limiter la longueur du texte car il y a des liens très long"*) — même famille de bug que les URLs de billetterie déjà rencontrées (`events.booking_url`/`screening_times.booking_url`, voir migrations `widen_url_columns_phase5`/`widen_screening_time_booking_url`, paramètres UTM/tracking dépassant 255 caractères). Fix : migration `widen_news_url_columns` passe les deux colonnes en `text` (au lieu d'un simple `string(N)` élargi, pour vraiment supprimer la limite plutôt que la reculer, conformément à la demande explicite) + suppression du `->maxLength()` correspondant sur les deux champs Filament. Test de régression : `NewsResourceEventFieldsTest::test_very_long_website_and_youtube_urls_are_accepted_without_truncation` (lien de plus de 255 caractères accepté et conservé intégralement en base).

### Colonnes de tableau admin redimensionnables (06/09/2026, demande client)

Demande client (`/admin/news`) : *"réduire un peu la colonne titre. Ou mieux, permettre d'étirer/réduire la largeur des colonnes."* — préférence explicite pour la solution générique plutôt qu'une largeur fixe sur une seule colonne d'une seule ressource.

Filament 3.3 (vérifié dans `vendor/filament/tables`) n'a pas de fonction native de redimensionnement de colonnes. Implémenté en JS vanilla (`resources/views/filament/resizable-columns.blade.php`, aucune dépendance ajoutée), injecté une seule fois pour tout le panneau via un render hook (`PanelsRenderHook::BODY_END` dans `AdminPanelProvider`) plutôt que dans chaque Resource — couvre les ~20 ressources d'un coup.

Fonctionnement : une poignée de redimensionnement (`::after`-like, `<span>` absolument positionné) est ajoutée sur chaque `<th>` ; au glisser, la largeur est appliquée à la fois au `<th>` et aux `<td>` correspondants (même index de colonne) de toutes les lignes, et le tableau bascule en `table-layout: fixed`. Persistée dans `localStorage` (clé = chemin de la page + index de colonne), donc par navigateur/admin — pas partagée entre postes, cohérent avec les autres préférences d'affichage Filament (colonnes masquées via `->toggleable()`, qui fonctionnent pareil).

Piège évité : les tableaux Filament sont rendus par Livewire et se re-rendent (remplacement du DOM) au tri/filtre/pagination sans rechargement de page complet — un simple listener au chargement de la page aurait perdu les poignées et les largeurs après la première interaction. Un `MutationObserver` sur `document.documentElement` ré-applique donc les largeurs sauvegardées et ré-attache les poignées à chaque mutation du DOM (avec un garde `dataset.twWidth` pour rester idempotent et ne pas re-déclencher indéfiniment l'observateur lui-même).

Test : `AdminPanelSmokeTest::test_resizable_columns_script_is_present_on_admin_pages` — vérifie que le script est bien servi sur une page admin représentative (le hook étant partagé par toutes les ressources, un test par ressource serait redondant).

## 17. Purge automatique du cache Cloudflare (06/09/2026, demande client)

Demande client : *"en prod, il y a Cloudflare et pour chaque ajout/modif/suppression, ça doit supprimer les caches Cloudflare des pages correspondantes (aussi pour la homepage si par exemple il s'agit d'un article qui s'affiche dans la page d'accueil)."*

**Analyse du mécanisme legacy** (`old/backEnd/app/Http/Controllers/SharedController.php` lignes ~1149-1430) : un mécanisme de purge Cloudflare existe déjà, avec les identifiants Cloudflare (Zone ID, email, clé API) codés EN CLAIR dans le code source. Vérification faite de sa couverture réelle : `purgeEntityCache($entity)` n'est réellement câblée que sur **3 entités** — `slider` (`SharedController.php`), `news` (`NewsController.php`), `agenda` (`AgendaController.php`). L'annuaire (`t_article`), le cinéma et les annonces classées **n'ont jamais eu** de purge Cloudflare, même dans le legacy. Un appel générique dans `BOController::create()` (lignes 279-289) qui aurait pu couvrir plus de cas est présent mais **commenté/mort** — jamais exécuté en production. Donc : la demande du client va au-delà de ce que faisait même l'ancien système, pas une simple reproduction.

**Implémentation** (`App\Services\Cache\CloudflareCachePurger`, `App\Contracts\HasCloudflarePurgeUrls`, `App\Observers\CloudflarePurgeObserver`) :

- **Tous** les modèles de contenu public sont couverts : `News`, `Event`, `Listing`, `Classified`, `Movie`, `Cinema`, `Slider`, `Page` — chacun implémente `cloudflarePurgeUrls(): array` retournant les URLs front impactées par son état actuel (sa propre fiche, l'index de sa section, ses catégories, et **la home** quand c'est pertinent — `News`/`Event`/`Listing`/`Classified`/`Movie` y apparaissent tous potentiellement, voir `HomeController::index()`).
- **Authentification par jeton API** (`Authorization: Bearer`), pas le couple email + clé API globale du legacy (identifiants en clair, mécanisme moins sûr et déprécié côté Cloudflare) — un jeton scopé "Zone.Cache Purge" limite les dégâts en cas de fuite. Config : `CLOUDFLARE_CACHE_PURGE_ENABLED` (défaut `false`, **jamais** activé en local/dev/test — forcé explicitement dans `phpunit.xml` en plus du défaut, défense en profondeur), `CLOUDFLARE_ZONE_ID`, `CLOUDFLARE_API_TOKEN`.
- **Découplage accumulation/envoi, essentiel** : un `Observer` générique (un seul, partagé par les 8 modèles) accumule les URLs en mémoire (`CloudflareCachePurger::queue()`, singleton, dédoublonnage par clé) à chaque sauvegarde/suppression — **aucun appel HTTP immédiat**. L'envoi réel (`flush()`, par lots de 30 URLs — limite de l'API Cloudflare `purge_cache` par liste de fichiers) n'a lieu qu'**une seule fois**, à la toute fin du processus (`app()->terminating()`, enregistré dans `AppServiceProvider`). Sans ce découplage, `scrape:cinema`/`scrape:events` (des centaines de `Movie`/`Event` sauvegardés en une seule exécution quotidienne) déclencheraient autant d'appels HTTP à l'API Cloudflare qu'il y a de lignes touchées — au-delà des quotas de purge de la plupart des plans Cloudflare. `app()->terminating()` se déclenche aussi bien en fin de requête HTTP (une sauvegarde admin Filament) qu'en fin de commande artisan (un scraping cron) : le même mécanisme couvre les deux cas sans code spécifique.
- **Changement de slug** : purge à la fois la nouvelle ET l'ancienne URL (sinon Cloudflare continuerait à servir la version en cache de l'ancienne URL jusqu'à expiration du TTL, alors que l'appli renvoie déjà un 404 dessus). Piège Eloquent rencontré et corrigé pendant l'implémentation : `getOriginal('slug')` ne convient PAS dans un listener `saved` — à ce stade, `performUpdate()` a déjà exécuté `syncChanges()` mais surtout, en pratique (vérifié empiriquement), la valeur retournée est déjà la NOUVELLE, pas l'ancienne. L'accesseur correct pour "la valeur juste avant CETTE sauvegarde" est `getPrevious()['slug']` — ajouté par Eloquent précisément pour ce besoin.
- **Piège de relation mise en cache** rencontré et corrigé (`Event::categories`, `Listing::categories`, `Slider::placements`) : `$this->categories` (accesseur magique) charge et **met en cache** la collection sur l'instance dès le premier accès. Si l'observer accède à cette collection lors du `saved()` du `create()` initial (relation encore vide), puis qu'on `attach()`/`create()` sur la relation et qu'on resauvegarde la MÊME instance en mémoire, l'accesseur magique renvoie la collection VIDE mise en cache, pas l'état réel en base — découvert via un test qui échouait (`Http::assertSent` ne trouvait pas les URLs de catégorie attendues). Fix : `$this->categories()->get()` (requête fraîche à chaque appel) au lieu de `$this->categories`.
- Ne lève jamais d'exception : une purge manquée (Cloudflare indisponible, jeton expiré...) est un défaut de fraîcheur temporaire (TTL du cache), jamais une raison de faire échouer une sauvegarde admin ou un cron de scraping — erreurs journalisées (`Log::channel('single')`), pas remontées.
- **Limitation assumée** : les pages `seo-menu-{slug}` (métadonnées SEO migrées du legacy via `migrate:seo`, une par ligne `t_seo`) ne sont actuellement rattachées à aucune route publique rendue (seule `seo-menu-annuaire` l'est, via `ListingController`) — `Page::cloudflarePurgeUrls()` ne mappe donc que les 3 clés effectivement lues (`home`, `contact`, `seo-menu-annuaire`), les autres ne purgent rien (pas de page cible réelle à purger).

**Tests** : `tests/Feature/CloudflareCachePurgeTest.php` (14 tests) — désactivé par défaut même avec zone/token configurés, activé mais mal configuré (skip propre), URLs correctes par modèle (home + index + fiche + catégories), changement de slug purge les deux URLs, une création ne tente jamais de purger une "ancienne" URL inexistante, suppression, lots de plus de 30 URLs envoyés en plusieurs appels, et une preuve de bout en bout via une VRAIE requête HTTP publique (`POST /annuaire/deposer`) confirmant que `app()->terminating()` déclenche bien le flush automatiquement (les autres tests appellent `flush()` manuellement, car `Livewire::test()` ne traverse pas le cycle complet requête → `Kernel::terminate()`).

**Ce qui reste à faire pour activer en production** : créer un jeton API Cloudflare (dashboard Cloudflare → Mes profils → Jetons API → modèle "Modifier le cache Cloudflare", restreint à la zone `toulouseweb.com`), renseigner `CLOUDFLARE_ZONE_ID`/`CLOUDFLARE_API_TOKEN`/`CLOUDFLARE_CACHE_PURGE_ENABLED=true` dans le `.env` de production. Rien d'autre à configurer côté serveur — le mécanisme est déjà entièrement câblé dans le code applicatif (pas un script cron séparé).

## 18. Audit des scrapers agenda vs. legacy (06/09/2026, demande client)

Demande client : *"vérifie bien les scrapings agendas que tout est bien fonctionnel par rapport à /old/."* Ré-audit complet, driver par driver, des 12 sources réelles (`app/Services/Scraping/Agenda/*Driver.php`) contre les méthodes `updateAgendafor*`/`getIdTheater*` correspondantes du contrôleur legacy (`old/backEnd/app/Http/Controllers/AgendaController.php`, ~4800 lignes) — sans modifier de code (audit de lecture seule), sans exécuter `scrape:events` (appels réseau réels non pertinents en sandbox).

**Résultat global initial : 4 OK, 6 problème mineur, 2 problème majeur.** Les 6 problèmes mineurs ont été corrigés le 06/09/2026 (accord client) — voir tableau mis à jour et section "Correctifs appliqués" ci-dessous. Les 2 majeurs restent inchangés, non entrepris (nécessitent une reconstruction substantielle, hors périmètre de cette correction ciblée) :

| Driver | Verdict | Constat |
|---|---|---|
| TheatreDeLaCiteDriver | ✅ OK | Fidèle, live-vérifié 30/30 ; capture du tarif même améliorée vs. le `price=0` mort du legacy. |
| ZenithDriver | ✅ OK | Portage OpenAgenda correct (domaine image, plafond de taille) ; live-vérifié 94/94. |
| GrandRondDriver | ✅ OK | Seul driver à répliquer intégralement le champ `schedule` ; site en creux de saison au moment de l'audit (légitime, documenté). |
| LeventDesSignesDriver | ✅ OK | Fidèle champ pour champ, y compris le correctif de succession de mois documenté. |
| MetropoleDriver | ⚠️ Mineur (non corrigé) | Mapping de catégories (le plus complexe des 12) parfaitement répliqué, MAIS le plafond de 300 événements de l'API OpenAgenda fait perdre silencieusement des événements réels sur cette agenda volumineuse, sans signal distinctif dans `ScraperRun`. Non corrigé : nécessiterait d'implémenter la pagination de l'API OpenAgenda, hors périmètre de cette correction (capture de champs + catégorie). |
| GaronneDriver | ✅ Corrigé | `price`/`schedule` désormais capturés via le 2e appel HTTP vers la billetterie (`fetchTicketingInfo()`) ; repli de catégorie aligné sur le legacy (id 7/"Spectacles" via `categoryByLegacyId(7)`, plus un slug "théâtre" deviné). |
| OdyssudDriver | ✅ Corrigé | `schedule` désormais capturé (`.field--name-dates .date-field-item`, une entrée "jour: heure" par représentation). |
| EscaleDriver | ✅ Corrigé | `schedule` désormais capturé ("à partir de {heure de fin}", reproduit exactement du legacy — `dateF`, pas `dateD`). |
| ArdeiDriver | ✅ Corrigé | `schedule` désormais capturé ("HH:MM" zéro-complété depuis `dateD`, reproduit exactement du legacy). |
| BijouDriver | ✅ Corrigé | `schedule` désormais capturé, en tableau (une entrée par séance) plutôt que la chaîne " / "-concaténée du legacy — amélioration délibérée, plus exploitable côté front. |
| CasinoBarriereDriver | ❌ Majeur (inchangé) | Site migré en Nuxt3/Vue3 : 133 spectacles trouvés mais 133 `skipped`, aucune donnée de détail (date, prix, lien) importable. Piste de fix (déchiffrer le payload Nuxt `_payload.json`) documentée mais non tentée — travail non trivial. |
| InterpreteDriver | ❌ Majeur (inchangé) | CMS entièrement remplacé (domaine `.fr`, WordPress "The Events Calendar") : `found=0`. URL de saison mise à jour (fetch réussit désormais) mais sélecteurs jamais reconstruits contre le nouveau CMS. |

### Correctifs appliqués (06/09/2026, accord client)

**Capture du champ `schedule`** (Garonne, Odyssud, Escale, Ardei, Bijou) : chaque driver reproduit désormais EXACTEMENT la formule de son propre code legacy (vérifiée à nouveau ligne par ligne dans `old/backEnd/.../AgendaController.php` avant correctif) — pas une formule générique unique, chaque salle avait sa propre bizarrerie (Escale utilise `dateF` la date de FIN pour un horaire "à partir de", Ardei utilise `dateD` la date de DÉBUT zéro-complétée, Garonne/Odyssud viennent d'un second scraping HTML, Bijou d'un tableau de séances). Stocké en tableau (une entrée par horaire/séance) plutôt que la chaîne concaténée du legacy pour Bijou/Odyssud — cohérent avec le cast `array` d'`Event.schedule` et plus exploitable côté front qu'une chaîne plate, une amélioration délibérée documentée dans chaque driver concerné.

**Repli de catégorie Garonne** : remplacé `EventCategory::where('slug', 'theatre')` (deviné, jamais confirmé contre le legacy) par `categoryByLegacyId(7, 'divers')` — id 7 = "Spectacles", le VRAI repli du legacy (`if (!$categId || $categId == 0) $categId = 7;`, ligne ~667), déjà utilisé tel quel par EscaleDriver/BijouDriver. Config `fallback_category_slug` retirée du seeder (devenue inutile).

**Affichage front** : `Event.schedule` n'était affiché nulle part avant ce correctif (capturé en base mais invisible) — ajout d'une ligne "Horaires" sur `agenda/show.blade.php`, visible uniquement quand renseigné, suivant le même pattern conditionnel déjà utilisé pour "Tarif"/"Lieu".

**Tests** : chaque driver corrigé a une assertion dédiée sur `$event->schedule` (valeur exacte attendue selon SA propre formule) dans son fichier `tests/Feature/Agenda/*ScraperTest.php` ; Garonne a aussi un test dédié pour le 2e appel HTTP (prix+horaire) et un pour le repli de catégorie ; `PublicContentPagesTest::test_agenda_show_renders_schedule_when_present` verrouille l'affichage conditionnel côté front.

**Constat transversal (non corrigé, distinct des 6 problèmes ci-dessus, hors du périmètre convenu) — aucun des 12 drivers ne désactive un événement disparu de sa source** : 5 méthodes legacy (Zenith, Metropole, Garonne, Casino Barrière, Odyssud, via `flushAgenda()`/un balayage `NOT IN` sur les slugs) mettaient `status = 0` sur les événements qui disparaissaient de la source avant de réinsérer les événements actuels — ce qui gérait le cas d'un spectacle annulé/retiré AVANT sa date prévue. Aucun driver refonte ne reproduit ce mécanisme. Impact partiellement atténué par `Event::scopeUpcoming()` (filtre par date, cache automatiquement un événement une fois sa date passée) mais **pas** un événement annulé avant sa date, qui resterait visible indéfiniment sur ces 5 sources. Ce constat avait été présenté séparément des "6 problèmes mineurs" à corriger — reste ouvert, disponible comme chantier distinct si le client le souhaite.

**Constat transversal nouveau — aucun des 12 drivers ne désactive un événement disparu de sa source** : 5 méthodes legacy (Zenith, Metropole, Garonne, Casino Barrière, Odyssud, via `flushAgenda()`/un balayage `NOT IN` sur les slugs) mettaient `status = 0` sur les événements qui disparaissaient de la source avant de réinsérer les événements actuels — ce qui gérait le cas d'un spectacle annulé/retiré AVANT sa date prévue. Aucun driver refonte ne reproduit ce mécanisme. Impact partiellement atténué par `Event::scopeUpcoming()` (filtre par date, cache automatiquement un événement une fois sa date passée) mais **pas** un événement annulé avant sa date, qui resterait visible indéfiniment sur ces 5 sources. Non documenté jusqu'ici comme limitation.

**Constat transversal (déjà connu, confirmé hérité, pas introduit)** : `events.external_ref` est indexé mais pas contraint unique en base, et aucun driver ne scope son `updateOrCreate` par `area_id` — deux venues dont le dédoublonnage collide (peu probable, chaque venue slugifie ses propres titres de spectacle) pourraient s'écraser mutuellement. Le schéma legacy avait la même faiblesse (`t_agendas.slug` non plus unique).

**Câblage cron/config vérifié sain** : `ScrapeEvents::handle()` isole bien les échecs par source (un `\Throwable` par source ne bloque pas les 11 autres) ; les 12 classes driver correspondent exactement aux 12 lignes de `AgendaScraperSourcesSeeder` (aucun orphelin dans un sens ou l'autre) ; `Schedule::command('scrape:events')->withoutOverlapping()` élimine le risque de double exécution concurrente qui aggraverait le risque de collision `external_ref` ci-dessus ; pas de bouton "scraper manuellement" pour l'agenda (contrairement au cinéma), donc pas de risque de run manuel + cron simultanés.

**Couverture de tests vérifiée** : les 12 drivers ont chacun un test dédié (`tests/Feature/Agenda/*ScraperTest.php`, 1 à 2 tests chacun) + `ScrapeEventsTest.php` pour le comportement d'orchestration générique (isolation des échecs, source inactive ignorée). Aucun test n'exerce le champ `schedule` pour les 5 drivers concernés — c'est exactement pourquoi la perte silencieuse n'avait pas été détectée par la suite existante.

**Suite donnée** : les 6 problèmes mineurs (capture de `schedule` sur 5 drivers + catégorie de repli Garonne) ont été corrigés le 06/09/2026, sur accord explicite du client suite à la présentation de cet audit — voir "Correctifs appliqués" ci-dessus. La désactivation des événements disparus (constat distinct, non inclus dans ces 6 problèmes) et les 2 problèmes majeurs (Casino Barrière, Les Grands Interprètes) restent des chantiers ouverts, non entrepris.

## 19. Inventaire cron serveur (06/09/2026, demande client)

Demande client : *"retourne-moi tous les API et commandes à mettre en place dans des tâches cron du serveur."*

**Différence d'architecture majeure avec le legacy** : l'ancien système n'a PAS de tâche cron interne — la planification est externe, au niveau de l'hébergeur, qui appelle des **URLs API HTTP** (`wget https://toulouseweb.com/backend/public/api/autoUpdateCinemaAllocine/{id}`, une entrée cron par salle/venue) sans dédoublonnage centralisé. La refonte utilise le planificateur natif de Laravel (`routes/console.php`, voir §11) : **une seule entrée cron serveur est nécessaire**, qui exécute des commandes artisan (processus interne PHP CLI), pas des appels HTTP vers des routes publiques. Il n'y a donc **aucune "API" à exposer ni à sécuriser pour le cron** dans la refonte — une simplification et une réduction de surface d'attaque volontaires par rapport au legacy (pas de route `/api/...` déclenchant un scraping accessible sans authentification depuis l'extérieur).

**1. Entrée cron serveur unique à configurer :**

```
* * * * * cd /chemin/vers/toulouseweb_refonte && php artisan schedule:run >> /dev/null 2>&1
```

**2. Ce que cette unique entrée déclenche en interne** (planifié dans `routes/console.php`, rien d'autre à ajouter côté serveur) :

| Commande | Rôle | Fréquence |
|---|---|---|
| `queue:work --stop-when-empty` | Traite la file d'attente (emails, traitement d'images) | Chaque minute |
| `sitemap:generate` | Régénère `sitemap.xml` (fichier statique) | Quotidien |
| `scrape:cinema` | Scraping AlloCiné, 24-25 salles actives (films, séances, horaires, liens de réservation) | Quotidien à 5h00 |
| `scrape:events` | Scraping agenda, 12 sources réelles (voir §18 pour l'état détaillé de chacune) | Quotidien à 5h30 |
| `content:mark-expired` | Statut `expired` sur événements/annonces dont la date est dépassée | Quotidien à 4h30 |
| `redirects:audit` | Repère les 404 fréquentes sans redirection associée (affichage console, pas d'action automatique) | Hebdomadaire |
| `App\Observers\CloudflarePurgeObserver` (pas une commande — déclenché automatiquement) | Purge Cloudflare des pages impactées par tout ajout/modif/suppression de contenu (voir §17) | À chaque sauvegarde admin ET à chaque exécution de `scrape:cinema`/`scrape:events` (un seul lot d'appels HTTP en fin de commande) |
| `App\Observers\GoogleIndexingObserver` (pas une commande — déclenché automatiquement) | Demande d'indexation Google Search Console à chaque ajout/modif/suppression d'actualité/événement/fiche annuaire/annonce (voir §20) | À chaque sauvegarde admin (PAS pendant `scrape:cinema`/`scrape:events`, volontairement exclu — voir §20) |

**3. Commandes de récupération ponctuelle — PAS de cron, à lancer manuellement au besoin** (contre une source de données précise, une seule fois ou en cas de besoin de réimport) :
`migrate:*` (cinema, events, listings, news, redirects, reference-data, seo, sliders, contacts, click-stats), `migrate:partner-sites`, `images:{movies,news,listings,amenities,partner-sites,events,sliders}` (import différé des médias — voir §13 "Import des images"), `stats:reset` (voir §21 — à exécuter UNE FOIS au moment de la bascule en production, jamais en cron).

**4. Pré-requis serveur pour que le cron fonctionne réellement** (voir §14) : PHP CLI accessible dans le `PATH` (ou chemin absolu dans la ligne cron), `APP_ENV=production`/`APP_DEBUG=false`, connexion DB de production déjà configurée dans le `.env` du serveur (les commandes de scraping/purge écrivent en base), et — pour que §17 (purge Cloudflare) et §20 (indexation Google) fonctionnent réellement en production — `CLOUDFLARE_CACHE_PURGE_ENABLED=true`/`CLOUDFLARE_ZONE_ID`/`CLOUDFLARE_API_TOKEN` ET `GOOGLE_INDEXING_ENABLED=true`/`GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64` renseignés dans ce même `.env` serveur (jamais dans le `.env` de dev/staging).

## 20. Demande d'indexation automatique Google Search Console (06/09/2026, demande client)

Demande client : *"C'est connecté aussi à google search console. Il faut donc qu'à chaque ajout/modif/suppression, cela fait une demande d'indexation automatique vers GSC."*

**Aucun équivalent legacy** : recherche faite dans `old/backEnd/` (routes, contrôleurs) — aucune trace d'appel à une API Google (Indexing, Search Console ou autre) nulle part dans le code source legacy. Mécanisme entièrement nouveau.

**⚠️ Search Console lui-même n'expose aucune API pour la demande d'indexation** — son bouton "Demander une indexation" dans l'interface web n'a pas d'équivalent dans l'API Search Console officielle (`searchconsole.googleapis.com`, qui ne couvre que sitemaps/analytics/vérification de propriété). Le mécanisme réellement disponible et implémenté ici est **l'API Indexing de Google** (`indexing.googleapis.com`), authentifiée par un compte de service Google Cloud (JWT signé RS256, flux OAuth2 "JWT Bearer", RFC 7523) — **officiellement documentée par Google uniquement pour les pages `JobPosting`/`BroadcastEvent`**. L'utiliser pour d'autres types de contenu (actualités, événements, annuaire, annonces) fonctionne en pratique (l'endpoint accepte n'importe quelle URL et déclenche une tentative d'exploration) mais n'est pas officiellement garanti par Google pour ces types — décision du client, appliquée telle quelle, documentée ici pour que ce ne soit pas une surprise si l'efficacité varie.

**Implémentation** (`App\Services\Seo\GoogleIndexingService`, `App\Contracts\HasGoogleIndexingUrl`, `App\Observers\GoogleIndexingObserver`) — architecture calquée sur la purge Cloudflare (§17) :

- **Modèles couverts** : `News`, `Event`, `Listing`, `Classified` — **délibérément SANS `Movie`/`Cinema`**, contrairement à la purge Cloudflare. Raison technique réelle : l'API Indexing traite **une seule URL par appel HTTP** (contrairement à Cloudflare qui accepte des lots de 30) et impose un quota de **200 requêtes/jour/projet par défaut**. `scrape:cinema` sauvegarde des centaines de `Movie` par exécution quotidienne (voir §17) — les inclure épuiserait à lui seul le quota journalier avant même qu'un contenu éditorial (une vraie actualité/un vrai événement publié dans la journée) n'ait sa chance d'être soumis le même jour.
- Chaque modèle implémente `publicUrl(): string` (son URL canonique, réutilisant les mêmes routes que la purge Cloudflare) et `isPubliclyVisible(): bool` (reproduit exactement la condition de visibilité publique déjà utilisée par le contrôleur/`scopePublished` correspondant — ex. `News` : statut `published` ET `end_date` non dépassée, comme `News::scopePublished()`).
- L'Observer envoie `URL_UPDATED` quand le contenu est ACTUELLEMENT visible publiquement, `URL_DELETED` sinon (brouillon, dépublié, expiré, ou réellement supprimé) — y compris pour un contenu qui n'a jamais été publié (une notification "supprimé" pour une URL que Google n'a de toute façon jamais indexée est sans effet réel, plus simple que de suivre la transition précise publié → dépublié).
- **Même découplage accumulation/envoi que Cloudflare** (`queue()`/`flush()`, singleton, `app()->terminating()`) — un seul lot de demandes en fin de processus, jamais un appel HTTP par modèle sauvegardé.
- **Garde de quota supplémentaire** (propre à cette API, pas nécessaire pour Cloudflare) : un compteur journalier en cache limite les envois réels à `GOOGLE_INDEXING_DAILY_QUOTA` (200 par défaut, configurable) — au-delà, les URLs restantes du même lot sont journalisées comme ignorées plutôt que d'échouer ou de risquer un vrai dépassement de quota côté Google.
- **Jeton OAuth2 mis en cache** (~55 min, un jeton Google dure 1h) — évite de re-signer un JWT et de refaire l'échange à chaque `flush()` alors que plusieurs sauvegardes admin peuvent se succéder dans la même heure.
- Authentification : `GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64` (le fichier JSON de clé de compte de service Google Cloud, encodé en base64 sur une ligne — évite les problèmes de retours à la ligne de la clé privée PEM dans un fichier `.env`). Désactivé par défaut (`GOOGLE_INDEXING_ENABLED=false`), jamais activé en local/dev/test (forcé explicitement dans `phpunit.xml` en plus du défaut).
- Ne lève jamais d'exception : une demande d'indexation manquée n'est jamais une raison de faire échouer une sauvegarde admin.

**Mise en place côté Google (à faire par le client/l'ops, pas dans ce dépôt)** : créer un projet Google Cloud, activer l'API "Web Search Indexing", créer un compte de service et télécharger sa clé JSON, ajouter l'adresse e-mail de ce compte de service comme **propriétaire** de la propriété dans Search Console (obligatoire — l'API refuse les URLs d'une propriété où le compte de service n'est pas propriétaire), encoder le fichier JSON en base64 (`base64 -w0 service-account.json`) et renseigner `GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64`/`GOOGLE_INDEXING_ENABLED=true` dans le `.env` de production.

**Tests** : `tests/Feature/GoogleIndexingTest.php` (7 tests) — désactivé par défaut même avec identifiants configurés, `URL_UPDATED` pour un contenu publié, `URL_DELETED` pour un brouillon et pour une suppression, quota journalier respecté (URLs excédentaires ignorées sans échec), jeton OAuth2 mis en cache entre deux `flush()` successifs, et une preuve de bout en bout via une vraie requête HTTP publique confirmant que `app()->terminating()` déclenche l'envoi automatiquement. Clé RSA de test générée hors-ligne via `openssl genrsa` (CLI) plutôt qu'à la volée via `openssl_pkey_new()` en PHP : cette dernière échoue sur l'environnement de développement Windows de ce projet (fichier `openssl.cnf` introuvable) — `openssl_sign()` (utilisé par le service réel), lui, n'a besoin que d'une clé PEM déjà fournie et n'est pas affecté par cette limitation d'environnement.

## 21. Remise à zéro des statistiques de clics (06/09/2026, demande client)

Demande client : *"active bien les stats dans le dashboard et réinitialise en vide, car le stat doit recommencer depuis cette refonte."*

**Constat** : les 3 widgets du dashboard (`ClicksOverview`/`ClicksByTypeChart`/`TopClickedEntities`, voir §13) fonctionnaient déjà correctement — aucun bug de fonctionnement trouvé, "activer les stats" ne nécessitait donc aucun correctif. Le vrai sujet est la seconde partie de la demande : la base de dev contenait déjà **2 454 647 lignes `click_events`** (migrées depuis `t_stat_counter` via `migrate:click-stats`, voir §10) au moment de cette demande — un dashboard fraîchement mis en ligne aurait donc affiché des mois d'historique legacy comme si c'était l'activité "d'aujourd'hui"/"des 30 derniers jours", exactement ce que le client ne veut pas.

**Fix** : nouvelle commande ponctuelle `php artisan stats:reset` (`--force` pour ne pas demander de confirmation, ex. script de déploiement) — vide `click_events`, avec confirmation interactive par défaut (action irréversible). À exécuter **une seule fois**, au moment de la bascule en production ("cutover") — après que `migrate:click-stats` ait éventuellement tourné (ou à la place, si on décide de ne jamais migrer l'historique). Pas un cron (voir §19).

Tests : `tests/Feature/ResetClickStatsTest.php` (4 tests — confirmation acceptée/refusée, `--force`, no-op sur une table déjà vide).

## 22. Cutover production — remigration complète depuis `toulouseweb_old` (06/09/2026)

Demande client : *"J'ai mis à jour la base de données toulouseweb_old avec les données de la prod. Efface tout dans la base toulouseweb et remets tout à jour avec les données de toulouseweb_old, sauf le login/mdp admin. Réuploade toutes les images de prod (old/backEnd/public/). Vérifie que tout est conforme."* — dernière étape avant bascule en production (hors du dépôt `old/`).

### Audit préparatoire (avant toute exécution)

Un audit complet en lecture seule a été fait AVANT d'exécuter quoi que ce soit, pour ne pas remigrer/réuploader à l'aveugle :
- Vérifié que l'admin actuel (`rado.rakotoarivelo@amws.space`) a encore le mot de passe par défaut du seeder — `migrate:fresh --seed` restaure donc exactement le même login, aucune préservation manuelle nécessaire.
- **Gap réel trouvé** : aucune commande `migrate:classifieds` n'existait — seules les catégories d'annonces (`t_annonce_category`) étaient migrées, jamais le contenu (`t_annonce`). Volume réel : 3 lignes (2020), dont une manifestement frauduleuse ("offre de prêt entre particuliers"). Comblé par une nouvelle commande `migrate:classifieds` + `images:classifieds` — les 3 lignes sont importées en statut `pending` (jamais publiées automatiquement, même pour du contenu migré — cohérent avec le brief §8), donc l'admin doit valider les 2 légitimes et rejeter le spam plutôt que de le voir apparaître en ligne de fait. `classifieds` n'avait pas de colonne `legacy_id` du tout (décision initiale documentée : "quasi inutilisées en legacy, non migrées telles quelles") — ajoutée par une migration dédiée pour permettre l'upsert idempotent comme partout ailleurs.
- **Bug réel trouvé et corrigé** : `ImportEventImages` n'indexait QUE `old/backEnd/public/agenda/` (sans "s") — une note antérieure de ce document qualifiait à tort `old/backEnd/public/agendas/` (792 fichiers, avec un "s") de "doublon probable, non prioritaire". Vérification faite : ce n'était pas un doublon, c'est un second dossier legacy distinct, source d'environ 82 % des images d'événements manquantes (867/897 échecs du dernier run avant correctif portaient le préfixe `"agendas/"`). Corrigé (le second dossier est maintenant indexé aussi) — **vérifié en conditions réelles après correctif : le taux d'échec est passé de 897 à seulement 30 (÷29)**.
- **Gap réel trouvé** : les icônes de catégories d'événements (`event_categories.icon`, ex. `agenda/soiree.png`) étaient déjà migrées en base par `migrate:reference-data` mais **jamais résolues/copiées vers le stockage** — cassées partout où affichées (front, admin) depuis le début. Comblé par une nouvelle commande `images:event-categories` (réutilise le même dossier `agenda(s)/` déjà indexé) — **vérifié : 18/21 icônes désormais résolues** (0 avant ce correctif).
- Portfolio "réalisations" de l'agence (`t_realisation_site`, 7 lignes, `old/backEnd/public/realisations/`) : aucun équivalent dans la refonte (page vitrine de l'agence elle-même, pas du contenu client) — **décision produit à prendre avec le client**, non traité ici faute de direction.
- Confirmé structurellement non récupérables depuis ce dépôt de référence (nécessitent un accès réel au stockage de production, pas juste au dump SQL) : une partie substantielle des images d'actualités (~40 %), de films (~90 % résolus, le reste en URLs AlloCiné directes déjà valides) et de fiches annuaire (~98 % résolus) — chiffres exacts ci-dessous.

### Séquence exécutée (dans cet ordre, sur la base de dev locale)

1. `php artisan migrate:fresh --seed` — DESTRUCTIF (toutes les tables supprimées et recréées), **action bloquée par le classificateur de permission automatique de l'environnement** jusqu'à autorisation explicite de l'utilisateur (voir aussi `stats:reset` déjà bloqué de la même façon en §21) — jamais contourné, l'utilisateur a confirmé vouloir que l'agent l'exécute directement.
2. `migrate:reference-data` → `migrate:listings` → `migrate:events` → `migrate:cinema` → `migrate:news` → `migrate:sliders` → `migrate:contacts` → `migrate:partner-sites` → `migrate:classifieds` (nouvelle) → `migrate:seo` → `migrate:redirects` — dans l'ordre documenté en §10, chacune vérifiée individuellement (aucune erreur silencieuse, tous les rejets journalisés sont des cas légitimes — vérifié par échantillonnage des logs, ex. `storage/logs/migration/seo.log` : les 14 390 rejets SEO sont des lignes legacy sans titre ni description).
3. Re-seed des sources de scraping (`ScraperSourcesSeeder`, `AgendaScraperSourcesSeeder`) — nécessaire après `migrate:fresh`, dépend de `migrate:cinema` déjà exécutée (résolution par `cinema_id`).
4. `images:amenities`, `images:partner-sites`, `images:sliders`, `images:classifieds` (nouvelle), `images:movies`, `images:news`, `images:listings`, `images:events`, `images:event-categories` (nouvelle) — dans cet ordre, chacune vérifiée.
5. `migrate:click-stats` **délibérément PAS exécutée** — voir §21/§10 point 11.
6. `php artisan stats:reset --force` — confirmé no-op (`click_events` déjà vide après `migrate:fresh`), exécuté quand même pour verrouiller explicitement l'intention.

### Résultat (comparé aux volumes legacy réels)

| Domaine | Lignes legacy réelles | Lignes migrées | Écart |
|---|---|---|---|
| Catégories (annuaire+agenda+annonces+news) | 1447+25+7+39 | identique | 0 |
| Areas (lieux) | 3845 | 3845 | 0 |
| Amenities | 19 | 19 | 0 |
| Listings (annuaire) | 2984 | 2978 | 6 lignes sans titre exploitable, journalisées |
| Events (agenda) | 19073 | 18773 | 300 lignes journalisées (dates/titres invalides) |
| Cinémas | — | 28 | — |
| Films | 17336 | 17336 | 0 |
| Séances / horaires | 41543 / — | 41543 / 311386 | 0 |
| News | 6197 | 6197 (+2 commentaires sur 14) | 0 |
| Sliders | — | 135 | — |
| Messages de contact | — | 55 | — |
| Sites partenaires | — | 8 | — |
| **Annonces (classifieds)** | **3** | **3** | **0 — comblé ce jour, voir ci-dessus** |
| Métadonnées SEO | — | 1294 (14390 lignes vides ignorées) | — |
| Redirections 301 | — | 6710 | — |
| Statistiques de clics | 2809058 (`t_stat_counter`) | **0 — délibéré** | voir §21 |
| Utilisateurs admin | 1 (préservé) | 1 (même email/mot de passe) | 0 |

**Résolution des images, vérifiée en conditions réelles après les correctifs ci-dessus** :

| Entité | Résolues / Total | Note |
|---|---|---|
| Amenities | 19/19 (100 %) | |
| Sites partenaires | 8/8 (100 %) | |
| Sliders | 134/135 (99,3 %) | |
| **Annonces** | **3/3 (100 %)** | comblé ce jour |
| Films (posters locaux) | 2553/2676 (95,4 %) | reste en URL AlloCiné directe le cas échéant |
| Fiches annuaire (logo+galerie) | 1789/1796 (99,6 %) | |
| Événements | 1752/1782 (98,3 %) | **avant correctif du bug `agendas/` : 881/1778 (49,5 %)** |
| **Catégories d'événements (icônes)** | **18/21 (85,7 %)** | **comblé ce jour — 0 avant** |
| Actualités | 2809/5564 (50,5 %) globalement, mais **seulement 23/233 (9,9 %) parmi les actualités PUBLIÉES** (voir §23) | limite structurelle du dump de référence pour la majorité, un vrai bug de répertoire corrigé pour le reste — voir §23 |

### Vérification finale

- Suite de tests complète rejouée après toutes les migrations : **214 passed (625 assertions)**, aucune régression.
- Pages publiques vérifiées en HTTP réel (200 partout) : `/`, `/actualites`, `/annuaire`, `/agenda`, `/cinema`, `/annonces`.
- Connexion admin vérifiée après remigration : même email, même mot de passe, rôle `super_admin` intact.
- 37 sources de scraping re-seedées (24-25 cinéma + 12 agenda).

### Ce qui reste ouvert, à trancher avec le client avant la mise en prod réelle

1. Portfolio "réalisations" de l'agence — inclure ou abandonner explicitement (voir ci-dessus).
2. Les images restantes non résolues (actualités en particulier, ~60 %) nécessitent un accès réel au stockage de production (`old/backEnd/public/` du serveur live, potentiellement plus complet que le dump de référence utilisé pour cette copie) — à rejouer une fois cet accès disponible, les commandes `images:*` sont idempotentes (un fichier déjà résolu n'est jamais retraité).
3. Deux incohérences mineures de nommage de dossier trouvées par l'audit, non bloquantes, non corrigées (hors périmètre "vérifier que tout est conforme") : `ImportEventImages` écrit dans `events/` en pratique un mélange historique `agenda/`+`events/` (fonctionnellement correct, juste incohérent visuellement) ; `PartnerSiteResource`/`MovieResource` n'ont pas de widget d'upload de fichier en admin (les colonnes `logo`/`poster` sont de simples champs texte) — l'import legacy fonctionne, mais un futur ajout manuel par un admin devra coller une URL au lieu d'uploader un fichier.

## 23. Images d'actualités quasi absentes sur le site public (07/09/2026, demande client)

Demande client, suite au rapport §22 : *"aucune image pour les actualités. À corriger."*

**Analyse** : la statistique globale du §22 (40,5 % résolues, toutes actualités confondues) était correcte mais **trompeuse** — elle mélangeait ~6000 actualités de 2007-2023 (brouillons/archivées, jamais visibles publiquement) avec les articles réellement publiés. Vérifié précisément : parmi les **233 actualités au statut `published`** (les seules visibles sur `/actualites`), **seulement 2 avaient une image résolue avant ce correctif** — d'où l'impression, exacte pour ce que le client voyait réellement sur le site, qu' "aucune" image ne fonctionnait.

**Cause racine identifiée** : les articles les plus RÉCENTS (2023-2026, ceux qui composent l'essentiel du statut `published`) référencent souvent une image déjà utilisée pour un événement ou une fiche annuaire — le site semble partager un même pool d'uploads entre actualités/agenda/annuaire plutôt que d'avoir un dossier `news/` strictement dédié à toutes les époques. **Même mécanisme que le bug déjà corrigé sur `ImportEventImages`** (répertoire de recherche manquant), mais ici l'amélioration est **partielle** : sur 226 actualités publiées avec une image non résolue, une recherche exhaustive dans TOUT `old/backEnd/public/` (index construit sur les ~35 000 fichiers, comparaison par nom de fichier sans extension) a retrouvé une correspondance pour seulement 21 d'entre elles — 14 dans `agendas/`, 3 dans `agenda/`, 3 dans `article/`, 1 dans `bonsplans/`. **Les 205 autres (90,7 % du reste) sont réellement absentes de ce dépôt `old/` de référence** — vérifié qu'aucune ne pointe vers une URL absolue (`http...`, qui n'aurait pas eu besoin d'import) : ce sont bien des noms de fichiers nus, introuvables.

**Fix appliqué** : `ImportNewsImages` indexe désormais aussi `agenda/`, `agendas/`, `article/` et `bonsplans/` en plus de `news/` (même ordre de priorité que la recherche : `news/` d'abord, les autres en repli, pour ne jamais préférer une correspondance accidentelle dans un autre dossier à un fichier réellement présent sous `news/`). Résultat vérifié après réexécution : **23/233 (9,9 %)** actualités publiées ont désormais une image résolue, contre 2/233 avant.

**Ce qui n'est PAS un bug de code, donc pas corrigible depuis ce dépôt** : les 210 actualités publiées restantes sans image référencent des fichiers (ex. `Laloum & Consuelo.webp`, `received_217755234232129.jpeg`, `T07689 - AFFICHE PIFTEAU - V5def.webp`) qui n'existent nulle part dans la copie `old/backEnd/public/` disponible ici. Cette copie a manifestement été capturée à un moment donné et n'a pas suivi les uploads plus récents faits directement sur le serveur de production — **seul un accès réel au stockage de production (le vrai `old/backEnd/public/` du serveur live, pas cette copie de référence) permettra de récupérer ces fichiers**. Les commandes `images:*` sont idempotentes : rejouer `images:news` une fois cet accès disponible ne retraitera que ce qui manque encore, sans risque.

Aucun test automatisé dédié (ces commandes `migrate:*`/`images:*` dépendent d'une vraie connexion `legacy` MySQL et d'un accès disque réel à `old/`, jamais exécutées dans la suite de tests — cohérent avec l'absence de tests pour les 9 autres commandes `images:*`/`migrate:*` existantes). Suite complète rejouée après ce correctif : 214 passed (625 assertions), aucune régression (le changement ne touche que le contenu de l'index de recherche d'un import ponctuel, pas le code applicatif runtime).

### Suite et résolution quasi complète (08/09/2026)

Le client a signalé que les fichiers manquants se trouvaient en réalité dans `old/backEnd/public/news/compressed/` (15 837 fichiers) — un sous-dossier de `news/`, absent au moment de l'analyse du 07/09/2026 ci-dessus (probablement ajouté par le client entre-temps, une fois informé du manque). **Aucun correctif de code n'a été nécessaire** : `LegacyImageImporter` utilise déjà un `RecursiveDirectoryIterator` (vérifié directement en PHP, hors du contexte de la commande, avant de conclure) — `news/compressed/` est indexé automatiquement dès lors qu'il existe et contient des fichiers, comme n'importe quel sous-dossier de `news/`. Une fois `images:news` rejoué : **229/233 (98,3 %)** actualités publiées ont désormais une image résolue (contre 23/233 avant), seules 2 restent introuvables (noms de fichiers avec caractères spéciaux/doublons d'extension, ex. `Stage Hockey RR toussaint 2024 recto.webp.webp`) — un résidu négligeable, non traité plus avant. Suite complète rerejouée : 214 passed (625 assertions), aucune régression.

## 24. Vérification finale SEO/GEO, bonnes pratiques, sitemap automatique (07/09/2026, demande client)

Demande client : *"fait une dernière vérification complète SEO/GEO, bonne pratique, que les pages soient légères, sitemap automatique après CRUD dans l'admin... pour que le site soit impeccable en référencement."*

### Bug réel trouvé et corrigé — `sitemap:generate` pouvait omettre des films à l'affiche

En vérifiant `GenerateSitemap` (jamais testé automatiquement jusqu'ici — aucun test n'existait pour cette commande, contrairement à ce qu'on pourrait attendre d'une commande qui ne dépend QUE de la base applicative, donc entièrement testable en sandbox, contrairement à `migrate:*`/`images:*`) : le filtre "film actuellement à l'affiche" **dupliquait** la logique de `CinemaController::currentlyValid()` mais **sans le correctif** déjà appliqué là-bas le 01/09/2026 (bug DATE-vs-DATETIME, voir §13) — comparait `end_date >= now()` (un objet Carbon complet) au lieu de `now()->toDateString()` contre une colonne `DATE` pure. Conséquence : un film dont la dernière séance se termine aujourd'hui pouvait disparaître du sitemap dès la première seconde après minuit, exactement le même bug que celui déjà corrigé côté front, mais jamais reporté ici puisque c'était un second endroit avec une copie indépendante du même code.

**Fix** : extraction de cette logique dans `Screening::scopeCurrentlyValid()` (un seul endroit, réutilisé par `CinemaController` ET `GenerateSitemap` désormais) — élimine le risque de divergence future entre les deux. Test de régression : `GenerateSitemapTest::test_movie_with_screening_ending_today_is_included` (aurait échoué avant ce correctif).

### Sitemap automatique après CRUD admin (nouveau)

Aucun mécanisme n'existait avant ce jour pour régénérer `sitemap.xml` autrement que par le cron quotidien (`Schedule::command('sitemap:generate')->daily()`, voir §11) — un ajout/modif/suppression en admin pouvait donc rester invisible du sitemap jusqu'à 24h.

- `App\Jobs\RegenerateSitemap` (`ShouldQueue`, `ShouldBeUnique`) + `App\Observers\RegeneratesSitemapObserver`, enregistré sur les 8 modèles réellement présents dans le sitemap (`Category`, `Listing`, `EventCategory`, `Event`, `Cinema`, `Movie`, `News`, `Classified` — voir `AppServiceProvider::SITEMAP_MODELS`).
- **En file d'attente, pas en ligne** : `sitemap:generate` parcourt potentiellement des dizaines de milliers de lignes — le faire de façon synchrone bloquerait chaque sauvegarde admin. Traité par `queue:work --stop-when-empty`, déjà planifié chaque minute (décision d'architecture "pas de worker permanent" sur hébergement mutualisé, voir §14) — la régénération arrive donc au plus tard une minute après la sauvegarde.
- **`ShouldBeUnique`** : si plusieurs sauvegardes se succèdent avant le prochain passage de `queue:work`, une seule régénération réelle est traitée (vérifié empiriquement : `Queue::fake()` applique lui-même la déduplication — 3 sauvegardes distinctes ne poussent qu'1 seul job réel, pas 3). Contrairement à `App\Observers\CloudflarePurgeObserver`/`GoogleIndexingObserver` (accumulation manuelle + `terminating()`), aucun service dédié n'est nécessaire ici : le mécanisme natif `ShouldBeUnique` de Laravel suffit, car il n'y a rien à accumuler (une régénération est toujours complète, jamais incrémentale par URL).
- **Volontairement SANS exclusion Movie/Cinema** (contrairement à `GOOGLE_INDEXING_MODELS`) : `scrape:cinema` sauvegarde des centaines de `Movie`/jour, mais `ShouldBeUnique` déduplique déjà — pas de risque de quota comme pour l'API Google Indexing (qui facture par appel HTTP réel, pas par tentative de dispatch).

Tests : `tests/Feature/GenerateSitemapTest.php` (8 tests — pages statiques, contenu publié inclus, brouillons/expirés exclus, le bug DATE ci-dessus, dispatch du job sur sauvegarde/suppression, dédoublonnage réel vérifié). Suite complète : voir résultat après cette section.

## 25. Audit SEO/GEO/bonnes pratiques/performance final (08/09/2026, demande client)

Demande client : *"fait une dernière vérification complète SEO/GEO, bonne pratique, que les pages soient légères... pour que le site soit impeccable en référencement."* Audit exhaustif (meta tags, structured data, GEO, poids des pages, accessibilité, robots.txt) fait en lecture seule contre le site réellement démarré (`curl` en direct, pas seulement lecture de code), puis correctifs appliqués pour chaque bug réel trouvé.

**Dimensions vérifiées OK, aucun correctif nécessaire** : poids des pages (bundle compilé ~58 Ko gzip total, purge Tailwind v4 complète via `@source`), pagination sur les 5 contrôleurs de listing publics, eager-loading vs. usage réel des relations dans les vues (aucun N+1 trouvé), `alt` sur toutes les images, `loading="lazy"` appliqué correctement (jamais sur les visuels au-dessus de la ligne de flottaison), maillage interne présent sur les 5 types de fiche détaillée, exactitude de `llms.txt`, robots.txt (pas de sur-blocage ni de sous-blocage trouvé).

**Bugs réels trouvés et corrigés :**

1. **La home n'utilisait jamais son contenu SEO migré** (le plus impactant) — `HomeController`/`ContactController` interrogent `Page::where('key', 'home'|'contact')` (code déjà correct), mais `MigrateSeo::findOrCreatePage()` créait ces pages avec la clé générique `seo-menu-{slug}` sur une base fraîchement migrée (le commentaire historique du code supposait à tort qu'une Page 'home' existerait déjà, créée par `DemoContentSeeder` — qui ne tourne jamais en production). Résultat confirmé en direct : `/` servait le titre générique du layout au lieu du vrai contenu migré ("ToulouseWeb.com | Sorties, Agenda, Restaurants & Commerces à Toulouse..."). **Fix** : `MigrateSeo::KEY_OVERRIDES` (`accueil` → `home`, `contact` → `contact`), idempotent et auto-réparant (une Page déjà migrée avec l'ancienne clé générique est corrigée au prochain passage de la commande).
2. **`/agenda`, `/annonces`, `/cinema` n'utilisaient jamais leur page "menu" migrée** (seul `/annuaire` avait ce repli, implémenté à l'origine). Les pages `seo-menu-agenda`/`seo-menu-annonces`/`seo-menu-cinema` existent en base avec un vrai contenu migré, jamais lues. **Fix** : `EventController`/`ClassifiedController`/`CinemaController` répliquent désormais le repli déjà utilisé par `ListingController::index()`. `/actualites` n'a, lui, jamais eu de page "menu" legacy équivalente (vérifié) — repli final hardcodé dans `NewsController` plutôt que de laisser cette page sur le générique.
3. **Image OG par défaut cassée (404)** — `public/images/og-default.jpg` n'a jamais existé ; confirmé activement utilisée (`SiteSetting.default_og_image_url` vide en base réelle). Chaque page sans image dédiée partageait un aperçu de lien cassé sur les réseaux sociaux. **Fix** : repli sur `branding/toulouseweb-icon.png` (icône de marque déjà en dépôt) — un vrai visuel, mais 180×180 est loin du format bannière 1200×630 optimal ; **reste à fournir par le client** un vrai visuel OG dédié.
4. **`MovieTheater` JSON-LD `url` invalide** sur 26/28 salles réelles — fragment de requête AlloCiné brut (`salle_gen_csalle=P0071.html`), pas une URI absolue, fait échouer la validation Rich Results Google. **Fix** : utilise la page canonique de la salle elle-même (toujours valide) plutôt que `external_url`.
5. **`LocalBusiness`/`Restaurant` JSON-LD `telephone` corrompu** sur 163/2978 fiches annuaire (5,5 %) — `phone` legacy mélangeant parfois téléphone/email/HTML brut (`"Tel: 06 07 50 52 98<br>Mail: info@..."`), rendu tel quel dans le JSON-LD, le lien `tel:` (URI invalide) ET le texte visible (le `<br>` littéral s'affichait comme texte sur la page, pas comme un retour à la ligne, à cause de l'échappement Blade). **Fix** : `Listing::cleanPhone()` (accesseur, `phone` reste inchangé en base pour que l'admin voie/corrige la vraie valeur) — coupe à la première balise `<br>` ou au premier marqueur email, puis retire les labels non numériques en tête ("Tel:", "Journée:"...). Meilleur effort assumé (données trop hétérogènes pour un fix garanti à 100 %), retourne `null` plutôt qu'une valeur fausse.
6. **La home n'avait aucun `<h1>`** — chaque section utilise un `<h2>` (`x-ui.section-heading`), le titre de slide du hero un simple `<p>`. **Fix** : `<h1 class="sr-only">` (même pattern déjà utilisé pour le lien d'évitement du layout) — signal SEO/accessibilité sans dicter de refonte visuelle non prévue ici.

**Améliorations mineures appliquées** (cheap, cumulatif avec le pass "impeccable") :
- `SeoResolverService` : troncature titre/description recodée avec `preserveWords: true` et `'…'` (coupait auparavant en plein milieu d'un mot sans aucune indication, ex. "...Commerces à" au lieu de "...Commerces à Toulouse").
- `twitter:image` ajouté (carte `summary_large_image` déclarée sans image dédiée jusqu'ici).
- `WebSite`/`SearchAction` JSON-LD ajouté sur toutes les pages (condition pour l'éligibilité "sitelinks search box" Google) — cible l'annuaire (plus gros volume de contenu), aucune recherche unifiée n'existant sur tout le site.
- `NewsArticle` JSON-LD : `description` passée par `strip_tags()` (un éditeur peut coller du HTML dans le simple `TextInput` `excerpt`, confirmé en direct) ; `publisher` ajouté (propriété recommandée par Google pour l'éligibilité complète aux résultats enrichis Article).
- `X-Robots-Tag: noindex` ajouté sur `/admin/*` (défense en profondeur — `robots.txt` bloque déjà l'exploration mais n'empêche pas une indexation d'URL nue si un lien externe y pointait).

**Non traité, signalé sans agir** : `SeoMeta::structured_data` (champ JSON-LD personnalisable) n'est exposé dans aucun formulaire Filament — dead code sans risque réel puisqu'aucun éditeur ne peut actuellement le renseigner ; GEO annuaire à 0 % (aucune fiche `listings` n'a de lat/lng, limitation déjà documentée, nécessiterait un projet de géocodage externe) ; `PartnerSiteResource`/`MovieResource` n'ont pas de widget d'upload fichier en admin pour `logo`/`poster` (imports legacy fonctionnent, juste pas d'UI pour un ajout manuel futur).

Tests : `tests/Feature/SeoAuditFixesTest.php` (14 tests, un par bug/gap ci-dessus), `tests/Unit/ListingCleanPhoneTest.php` (11 tests, variantes réelles de données corrompues trouvées en base + non-mutation de la colonne brute). Suite complète : 247 passed (698 assertions), aucune régression.

## 26. CI/CD GitHub Actions — déploiement automatique vers Infomaniak (08/09/2026, demande client)

Demande client : *"J'ai un github (+ github action disponible) connecté sur ce projet. Sur le nouveau serveur de prod, on a `043e6cgnrn.preview.infomaniak.website` comme domaine temporaire avant que je bascule le DNS final toulouseweb.com vers ce nouveau serveur. On a aussi un accès ssh (non root car serveur mutualisé). Le répertoire de base du domaine est `/sites/toulouseweb.com/`. J'ai déjà créé la base de données vide."*

Contraintes qui déterminent l'architecture : hébergement **mutualisé** (pas de root, pas de Docker, pas de systemd/Supervisor pour un worker permanent), accès **SSH non-root**, GitHub Actions déjà disponible sur le dépôt. Le projet était déjà conçu pour ce type d'hébergement AVANT cette demande (§14 : un seul cron, `queue:work --stop-when-empty` plutôt qu'un worker permanent, tout piloté par `Schedule::` dans `routes/console.php`) — le CI/CD n'a donc rien eu à changer côté application, seulement à automatiser le TRANSPORT du code vers le serveur.

### Décisions prises avec le client (3 questions posées, réponses ci-dessous)

1. **Racine du document** : le client peut régler, dans le manager Infomaniak, la racine du site sur un sous-dossier au choix → réglée sur `<DEPLOY_PATH>/public`. Conséquence directe : le code Laravel (dont `.env`, `app/`, `vendor/`...) peut vivre tel quel dans `/sites/toulouseweb.com/`, SANS bricolage (pas besoin de sortir `public/` du reste de l'arborescence ou d'un `index.php` shim à la racine — solution qui aurait été nécessaire si la racine avait été figée sur `/sites/toulouseweb.com/` lui-même).
2. **Stratégie de déploiement** : déploiement simple "en place" (écrase les fichiers à chaque déploiement) plutôt qu'un schéma `releases/<horodatage>/` + lien symbolique `current` (zero-downtime, rollback instantané). Choix du client, cohérent avec le stade actuel (domaine de PRÉVISUALISATION, pas encore le trafic réel — la bascule DNS est un événement séparé, ultérieur). Le schéma `releases/current` reste documenté ici comme évolution possible si le déploiement en place devient gênant une fois en trafic réel : il ne demanderait qu'un changement du script rsync (cibler `releases/$(date +%s)/` au lieu de `<DEPLOY_PATH>/` directement, puis basculer un lien symbolique `current` après un déploiement réussi) — aucun changement côté application.
3. **Branche de déploiement** : `main`. La branche de travail courante (`phase-3-4-10-scaffold-design-homepage`) devra être fusionnée dans `main` avant le premier déploiement automatique.

### Pourquoi construire les assets en CI plutôt que sur le serveur

`composer install`/`npm run build` tournent sur le runner GitHub (`ubuntu-latest`), PAS sur le serveur Infomaniak via SSH. Trois raisons : (a) éviter toute incertitude sur la présence/version de Node sur un hébergement mutualisé (souvent absent ou très ancien, alors que Composer/PHP y sont presque toujours disponibles) ; (b) éviter d'épuiser une éventuelle limite mémoire PHP CLI stricte du mutualisé sur un `composer install` avec résolution de dépendances ; (c) garantir que ce qui est testé par la suite de tests (qui tourne avec les MêMES `composer.lock`/dépendances) est EXACTEMENT ce qui est déployé. Conséquence : `vendor/` et `public/build/` sont transférés par `rsync` comme n'importe quel autre fichier — pas de `composer install` ni de `npm run build` exécuté côté serveur.

### Exclusions rsync — ce qui ne doit JAMAIS être écrasé par un déploiement

`rsync -az --delete` resynchronise l'arborescence à l'identique du dépôt, y compris en SUPPRIMANT côté serveur tout fichier absent du dépôt — nécessaire pour nettoyer les anciens fichiers d'assets Vite hashés (`public/build/assets/*.js` d'une build précédente) à chaque déploiement, mais dangereux pour tout ce qui doit persister entre deux déploiements. D'où la liste d'exclusions dans `.github/workflows/deploy.yml` :
- `.env` — configuration serveur, créée une seule fois à la main, jamais versionnée ni régénérée par le CI.
- `storage/app` — contient les médias uploadés (Spatie MediaLibrary : logos, photos annuaire, sliders...) ET le lien symbolique cible de `public/storage`. Un `--delete` sans cette exclusion effacerait tous les médias en production à chaque déploiement de CODE.
- `storage/logs` — logs applicatifs, valeur purement opérationnelle, sans rapport avec le code déployé.
- `public/storage` — le lien symbolique lui-même (créé par `artisan storage:link`, généralement idempotent mais pas destiné à être recréé par rsync à chaque fois).
- `public/hot` — marqueur du serveur de dev Vite (`npm run dev`) ; ne doit jamais exister en production, exclu par précaution même s'il ne devrait normalement jamais être présent dans le dépôt.

`storage/framework/*` (vues compilées, sessions fichiers, cache de framework) n'est volontairement **pas** exclu : ce sont des caches éphémères que Laravel régénère à la demande — les resynchroniser depuis le squelette du dépôt à chaque déploiement (`--delete` compris) est sans risque, et permet même de recréer automatiquement l'arborescence `storage/framework/{cache,sessions,views}/` au tout premier déploiement (seuls `storage/app` et `storage/logs` doivent être créés à la main une seule fois avant le premier déploiement, voir checklist README).

### Robustesse : ne jamais rester bloqué en mode maintenance

Le script SSH post-déploiement passe le site en maintenance (`artisan down`) le temps des migrations, puis le remet en ligne (`artisan up`) à la fin. Avec `set -e` (le script s'arrête à la première commande en échec), un `artisan migrate --force` qui échouerait aurait arrêté le script AVANT d'atteindre le `artisan up` final — laissant le site en mode maintenance indéfiniment jusqu'à une intervention manuelle, pour une panne qui aurait dû être limitée à "le déploiement n'a pas mis à jour le code/schéma". Évité par un `trap '... artisan up || true' EXIT` posé juste avant le `artisan down` : `artisan up` s'exécute donc TOUJOURS en sortie de script, succès ou échec.

### Pourquoi `.env` et les identifiants de base ne transitent jamais par GitHub Actions

Choix délibéré : le pipeline CI/CD ne reçoit et ne manipule QUE des secrets de connexion SSH (hôte/port/utilisateur/clé) — jamais les identifiants de base de données de production, jamais le contenu de `.env`. `.env` est créé une seule fois à la main sur le serveur (checklist README), en dehors de toute automatisation. Réduit la surface d'exposition : une fuite des secrets GitHub Actions du dépôt ne donnerait accès qu'au transport de code (déjà public via le dépôt lui-même), jamais directement à la base de données de production.

### Transfert des données et médias existants — hors du périmètre du CI/CD

Le CI/CD déploie du CODE, jamais de données. La base de données de production (vide, déjà créée par le client) et les médias déjà résolus lors du cutover local (§22/§23 — migration complète depuis `toulouseweb_old`, imports d'images) doivent être transférés une seule fois, manuellement, avant le premier déploiement automatique : export/import SQL (`mysqldump`/import Infomaniak) pour la base, `rsync`/`scp` séparé vers `storage/app/public/` pour les médias (checklist complète : `README.md` § CI/CD).

### Ce qui reste à faire par le client, hors de portée de ce dépôt

- Créer la clé SSH dédiée au déploiement et l'ajouter à `~/.ssh/authorized_keys` sur le serveur (ne jamais réutiliser une clé personnelle).
- Renseigner les 5-6 secrets GitHub (`DEPLOY_SSH_HOST`/`PORT`/`USER`/`PRIVATE_KEY`/`DEPLOY_PATH`, `DEPLOY_PHP_BIN` si besoin).
- Vérifier la version de PHP réellement résolue par une session SSH non-interactive (`ssh user@host 'php -v'`) — doit être ≥ 8.2, cohérente avec `composer.json` et avec la version choisie dans `setup-php` du workflow.
- Enregistrer la tâche planifiée côté manager Infomaniak — en pratique un **WebCron** (URL), pas un crontab serveur (confirmé impossible sur ce compte, voir §27).
- Fusionner la branche de travail courante dans `main` avant le premier déploiement automatique.
- Une fois la bascule DNS `toulouseweb.com` effectuée : mettre à jour `APP_URL` dans le `.env` de production et relancer `config:cache` (le workflow ne touche jamais `.env`, ce changement reste manuel).

## 27. Tâche planifiée en production — WebCron Infomaniak, pas de crontab serveur (09/09/2026, demande client)

Après le premier déploiement CI/CD réel (§26), le client a tenté d'enregistrer le cron unique documenté (`* * * * * php artisan schedule:run`) et a trouvé, dans le manager Infomaniak, un "Planificateur de tâches" qui ne propose de configurer qu'une **URL à exécuter** (capture d'écran fournie) — confirmé par ailleurs en SSH : `crontab -l` retourne *"You (uid394217) are not allowed to use this program"* pour ce compte. Aucun crontab serveur brut n'est possible sur ce plan mutualisé — seul un WebCron (appel HTTP périodique) l'est.

### Pourquoi ça casse le mécanisme existant

`routes/console.php` s'appuie entièrement sur `Schedule::` (`Illuminate\Console\Scheduling`), qui suppose que `php artisan schedule:run` est invoqué **au moins chaque minute** : à CHAQUE invocation, le scheduler compare l'heure courante à l'expression cron de chaque tâche (`dailyAt('05:00')` = `0 5 * * *`, `weekly()` = `0 0 * * 0`...) et ne lance la tâche que si ça matche **exactement**, à la minute près. Avec un WebCron qui n'appelle une URL qu'une fois par jour à une heure fixe (ex. 8h) :
- Une tâche `dailyAt('05:00')`/`dailyAt('05:30')`/`dailyAt('04:30')` ne matcherait **jamais** (l'invocation n'a jamais lieu à ces heures précises).
- `Schedule::command('sitemap:generate')->daily()` (minuit) ne matcherait jamais non plus pour la même raison.
- `Schedule::command('redirects:audit')->weekly()` (dimanche minuit) : jamais.
- Seul `queue:work --stop-when-empty` (`everyMinute()`) aurait une chance de tourner, mais seulement une fois par jour au lieu de chaque minute — latence de traitement de la file (régénération de sitemap après CRUD, §14) qui passerait de la minute à 24h.

Bref : brancher le WebCron directement sur `php artisan schedule:run` aurait pour effet que **rien de ce qui dépend d'un horaire précis ne se déclencherait jamais**, silencieusement (aucune erreur visible — juste des tâches qui ne tournent pas).

### Solution retenue : contourner `Schedule::` en production, pas l'adapter

Plutôt que de réécrire tous les horaires en `dailyAt('08:00')` (ce qui resterait fragile : un WebCron n'a généralement pas de garantie de précision à la minute près, et un imprévu de propagation/lag côté hébergeur suffirait à faire à nouveau tout rater), la nouvelle commande `App\Console\Commands\RunWebCron` (`php artisan webcron:run`) appelle directement, en séquence, les commandes qui doivent tourner au moins une fois par jour — sans passer par `Schedule::` ni dépendre du timing exact de l'invocation :

```
queue:work --stop-when-empty
sitemap:generate
scrape:cinema
scrape:events
content:mark-expired
redirects:audit   (seulement si now()->isSunday())
```

`routes/console.php` (`Schedule::`) reste inchangé et n'est pas mort : utile en local (`php artisan schedule:work`), et repris tel quel si l'hébergement change un jour pour un vrai crontab serveur — les deux mécanismes ne se recoupent pas en production puisque rien n'y invoque `schedule:run`.

Toutes les commandes appelées par `webcron:run` sont déjà idempotentes/sûres à rejouer plusieurs fois par jour (scrapers en upsert, `sitemap:generate` régénère un fichier, `queue:work --stop-when-empty` s'arrête proprement s'il n'y a rien à traiter) — donc si le client configure le WebCron plus souvent qu'une fois par jour (ex. toutes les 15 minutes, si l'interface Infomaniak le permet à l'étape suivante du formulaire), rien ne casse, et la latence de traitement de la file d'attente/des indexations s'améliore d'autant. Le filtrage `redirects:audit` par `now()->isSunday()` reste correct dans ce cas (la sous-commande est simplement rappelée plusieurs fois le même dimanche, sans effet indésirable — elle ne fait qu'afficher un tableau, aucune écriture en base).

### Exposition HTTP : `App\Http\Controllers\WebCronController`

Le WebCron Infomaniak n'appelle qu'une URL — `webcron:run` est donc exposée via `GET /webcron/{token}`. Protection : un jeton long et aléatoire (`WEBCRON_SECRET`, généré par le client, jamais celui d'exemple du `.env.example`) comparé en temps constant (`hash_equals`) pour ne pas laisser fuiter d'information par le temps de réponse ; un jeton invalide répond 404 (pas 403), pour ne rien révéler de l'existence de la route à un client qui devinerait au hasard. La route est aussi listée dans `robots.txt` (`Disallow: /webcron`) par précaution supplémentaire, bien qu'un jeton aléatoire de 40 caractères rende un accès par force brute non réaliste.

### Ce que le client doit configurer dans le manager Infomaniak

Un seul WebCron, "URL à exécuter" = domaine du site + `/webcron/<WEBCRON_SECRET>`, fréquence une fois par jour à 08:00 (heure française) — voir `README.md` § "Tâche planifiée (WebCron Infomaniak)" pour la procédure pas à pas correspondant exactement au formulaire du manager (capture d'écran fournie par le client : "Planifier une tâche" → Configuration → URL à exécuter → étape fréquence).

Tests : `tests/Feature/WebCronTest.php` (jeton correct/incorrect, `robots.txt`, filtrage `redirects:audit` par jour de la semaine via `travelTo()`).

## 28. Notifications admin par email + upload d'image sécurisé + nouveaux dépôts publics (09/09/2026, demande client)

Quatre demandes liées, traitées ensemble :

1. *"Dans le front pour 'Deposer une annonce' et 'Proposer un événement', est-ce possible d'ajouter un upload de fichier image sécurisé : ne pas uploader que des fichiers images, et vérifier que ce ne sont pas des faux images (hack avec extension d'image)"*
2. *"Est-ce qu'il y a des envois de mail pour toute demande venant d'un formulaire dans le front ? Si oui, quel mail est le destinataire. Sinon mettre en place dans .env un variable pouvant ajouter un ou plusieurs mail admin."*
3. *"Ajouter un bouton qui affiche un formulaire pour faire une demande d'ajout dans l'annuaire dont un choix entre gratuit limité ou payant qui est complet mais à valider. Et envoi de mail à l'admin aussi. Analyse car il y un formulaire équivalent dans /old/ pour inspiration."*
4. *"Ajouter un bouton qui affiche un formulaire pour faire une demande d'ajout d'actualité : mail vers l'admin."*

### Réponse à la question 2 : AUCUN email n'était envoyé nulle part

Audit complet des 4 formulaires publics existants (`ContactController`, `ClassifiedController`, `EventController`, `ListingController`) : aucun n'envoyait le moindre email, ni à l'équipe ni au visiteur — tout se limitait à un enregistrement en base (`status = 'pending'`) que l'équipe ne pouvait découvrir qu'en consultant l'admin manuellement. Confirmé par une recherche exhaustive (`grep -rn "Mail::\|Notification::\|->notify("` sur `app/`) : aucune classe `Mailable`/`Notification`, aucun appel `Mail::` en dehors de Filament (qui ne sert qu'aux notifications *dans* l'interface admin, jamais par email).

**Mis en place** : `ADMIN_NOTIFICATION_EMAILS` dans `.env` (une ou plusieurs adresses séparées par des virgules, voir `config/services.php` clé `admin_notifications.emails`) — vide par défaut, aucune notification tant que le client n'a pas renseigné au moins une adresse.

### Architecture des notifications : `App\Support\AdminNotifier` + `App\Mail\AdminNotification`

Une seule classe `Mailable` générique (`AdminNotification` : titre + paires libellé/valeur + lien optionnel vers l'admin) plutôt que 5 quasi identiques (contact, annonce, événement, fiche annuaire, actualité) — le contenu varie, pas la structure d'envoi. `AdminNotifier::send()` centralise l'appel : no-op silencieux si aucune adresse configurée, échec journalisé (`Log::error`) mais jamais fatal — un problème SMTP ne doit jamais faire échouer la soumission du visiteur, dont la donnée est de toute façon déjà enregistrée en base à ce stade.

**Envoi volontairement SYNCHRONE, jamais `->queue()`** : ce projet n'a pas de worker de file permanent, seulement un déclenchement WebCron pouvant aller jusqu'à une fois par jour (§27) — une notification de modération mise en file arriverait bien trop tard pour être utile. Même philosophie que la purge Cloudflare/l'indexation Google (§17/§20), déjà synchrones pour la même raison.

Câblée sur les 5 formulaires (contact, annonce, événement, fiche annuaire, **et** la nouvelle proposition d'actualité), chacun avec un lien direct vers la fiche à valider dans l'admin (`route('filament.admin.resources.{ressource}.edit', $record)`).

### Réponse à la question 1 : upload d'image sécurisé (`App\Rules\GenuineImage` + `App\Services\Uploads\ImageSanitizer`)

Aucun des deux formulaires (`annonces/deposer`, `agenda/proposer`) n'acceptait la moindre image auparavant — fonctionnalité entièrement nouvelle, pas une sécurisation d'un upload existant.

Défense en profondeur à deux niveaux, tous deux nécessaires :
1. **Validation** (`'image', 'mimes:jpeg,png,webp'` + `new GenuineImage()`) : la règle Laravel `image` inspecte déjà le contenu réel (pas que l'extension déclarée par le client), `GenuineImage` ajoute un contrôle explicite (`getimagesize()` doit réussir ET détecter un des 3 formats autorisés) qui documente l'intention et protège aussi contre un contournement de la détection MIME. Testé en conditions réelles (`UploadedFile::fake()->create('malware.jpg', 10, 'image/jpeg')` — MIME déclaré "image/jpeg", contenu aléatoire non décodable) : correctement rejeté avec une erreur de validation, la soumission n'est PAS enregistrée en base.
2. **Ré-encodage** (`ImageSanitizer::sanitizeToTempFile()`, GD natif — `imagecreatefromjpeg/png/webp` puis `imagejpeg/png/webp`) : la validation seule ne suffit pas contre un fichier "polyglotte" (données image valides en tête, charge utile ajoutée après — `getimagesize()`/GD réussissent à décoder, un autre programme qui lirait le fichier brut pourrait lire autre chose). Ré-encoder entièrement à partir des pixels décodés par GD purge par construction tout ce qui n'est pas un pixel réellement décodé, quel que soit ce que contenait l'original. Aucune dépendance externe (Intervention Image...) : GD est déjà une extension PHP embarquée, confirmée présente en local et sur le serveur de production (§26/§27).

Stockage : `Classified` utilise déjà Spatie MediaLibrary (`registerMediaCollections()` → collection `photos`) — le fichier temporaire sanitisé est passé à `addMedia()` (jamais le fichier uploadé brut). `Event` n'a qu'une colonne `image` texte simple (comme `News`, pas de MediaLibrary) — `ImageSanitizer::sanitizeAndStore()` stocke sur le disque `public` et retourne le chemin relatif, même convention que `Forms\Components\FileUpload::make('image')->directory('events')` côté admin (`EventResource`).

### Réponse à la question 3 : choix gratuit/payant sur le dépôt annuaire (déjà existant, enrichi)

Le bouton "+ Ajouter mon établissement" et le formulaire `/annuaire/deposer` existaient déjà, mais forçaient systématiquement `tier = 'free'` côté serveur, sans aucun choix laissé au visiteur.

**Inspiration `/old/`** (analyse demandée par le client) : le formulaire legacy équivalent (`old/client-app/pages/referencer-site/{gratuit,payant}.vue` + `ArticleController::addArticle()` + `Mailer::referencer()`) confirme que la distinction gratuit/payant legacy était déjà une simple valeur binaire (`payant = 0|1`, colonne `t_article.payant`), pas une structure de "formule" plus complexe — cohérent avec l'enum `tier` déjà en place (`free`/`paid`) dans la refonte, aucun nouveau champ nécessaire. **Deux bugs legacy réels identifiés, volontairement NON reproduits** :
- Le formulaire public ne transmettait jamais de `statut`, donc la ligne tombait sur la valeur par défaut `statut = 1` (publiée immédiatement) au lieu de `2` (en attente) — malgré le texte affiché au visiteur ("doit être validé par l'équipe"). La modération promise n'était donc, en pratique, jamais appliquée pour les dépôts publics.
- L'email de notification partait vers une adresse webmaster codée en dur (`contact@toulouseweb.com`, avec un override de dev commenté directement dans le code source), pas configurable.

**Implémentation refonte** : un choix `tier` (radio gratuite/payante) ajouté au formulaire, mais `status` reste **toujours** forcé à `pending` côté contrôleur quel que soit le tier — jamais de publication automatique, y compris pour une demande payante (contrairement au bug legacy ci-dessus). Champs "fiche complète" (accroche, description, site web, lien de réservation — mêmes champs que la section "Contenu enrichi" de `ListingResource` côté admin) révélés via Alpine.js (`x-show="tier === 'paid'"`) seulement quand la formule payante est choisie, mais toujours acceptés côté validation même si envoyés avec le tier gratuit (un visiteur qui les enverrait quand même n'a pas de raison d'être bloqué). Logo/galerie photo (upload) volontairement laissés à l'admin après validation — non demandés explicitement, contrairement aux deux formulaires image de la question 1.

### Réponse à la question 4 : nouveau dépôt public d'actualité

Fonctionnalité entièrement nouvelle (aucun équivalent legacy trouvé, aucune route existante) : bouton "Proposer une actualité" sur `/actualites`, formulaire `/actualites/proposer` (titre, catégorie, résumé, texte, email du proposant), `NewsController::create()/store()`. Même modèle de modération stricte que les 3 autres dépôts : `status` toujours forcé à `pending`. Nouvelle colonne `news.submitter_email` (migration `add_submitter_email_to_news_table`) — distincte de `news.email` (email de contact PUBLIC affiché sur une fiche actualité-événement, ajouté le 03/09/2026, brief "informations pratiques") : `submitter_email` n'est jamais affiché publiquement, sert uniquement à l'équipe pour recontacter la personne ayant proposé l'actualité.

Tests : `tests/Feature/PublicSubmissionNotificationsTest.php` (10 tests — notification envoyée/absente selon configuration, image genuine acceptée et sanitisée pour Classified/Event, fichier déguisé en image rejeté pour les deux, formule annuaire respectée avec statut toujours "pending", valeur de tier invalide rejetée, dépôt actualité complet avec notification).

## 29. Nettoyage du HTML/entités legacy dans les champs texte (11/09/2026, demande client)

Signalé par le client avec une capture d'écran d'une fiche annuaire réelle : *"pour les anciens annuaires, les textes étaient en HTML avec balisage [dans] la base"* — la fiche affichait littéralement `<p>- D&eacute;pannage - R&eacute;paration<br />...</p>` au lieu d'un texte lisible.

**Cause** : ces colonnes viennent d'un éditeur WYSIWYG legacy qui stockait directement du HTML + entités HTML, alors qu'elles sont rendues ici comme du texte : `Listing.description`/`Event.description` via `{!! nl2br(e($valeur)) !!}` (`e()` échappe les caractères spéciaux mais ne décode PAS les entités HTML — `&eacute;` reste "&eacute;" à l'écran, un vrai `<br />` original devient le texte littéral une fois échappé), `Listing.short_description` via `{{ }}` simple (même souci). Portée réelle mesurée en base : `listings.description` (1 123 lignes), `listings.short_description` (251), `events.description` (4 392), `news.excerpt` (6 082) — soit environ 11 800 lignes affectées au total. `Classified.description` : 0 ligne affectée (vérifié, jamais eu ce problème). `News.body` : non concerné — déjà rendu en HTML brut non échappé (`{!! $news->body !!}`), les entités s'y décodent nativement dans le navigateur.

**Choix : corriger en base plutôt que dans chaque vue** (le client proposait les deux options) — un seul passage bénéficie à la fois à l'affichage public, aux meta-descriptions SEO (`SeoResolverService::generateDescription()` utilise déjà ces mêmes colonnes) et à l'admin (qui affichait, lui aussi, du HTML brut dans un simple champ texte). Contrairement à `Listing::cleanPhone()` (§25 — données réellement ambiguës, gardées en base pour relecture admin), il n'y a ici aucune ambiguïté : personne ne veut de balises/entités littérales dans un champ texte, une réécriture directe est donc appropriée.

**Commande** : `php artisan content:clean-legacy-html` (`--dry-run` disponible) — convertit `<br>`/les sauts de paragraphe en vrais retours à la ligne AVANT de retirer les balises (sinon une liste à puces "- A -<br>- B -" recollerait en "- A - - B -"), décode les entités HTML (`html_entity_decode`), puis normalise les espaces/retours à la ligne superflus laissés par le nettoyage.

**⚠️ Point de vigilance traité explicitement** : la commande écrit via le query builder (`DB::table(...)->update(...)`), JAMAIS via Eloquent `->save()` — sur ~11 800 lignes réelles, un `save()` en boucle aurait déclenché `CloudflarePurgeObserver`/`GoogleIndexingObserver`/`RegeneratesSitemapObserver` des milliers de fois (purge Cloudflare en rafale, quota d'indexation Google de 200/jour épuisé instantanément, régénérations de sitemap en boucle) pour une simple correction de texte sans rapport avec un vrai changement de contenu public. Vérifié par un test dédié (`Http::fake()` + Cloudflare activé) : aucun appel HTTP sortant déclenché par la commande.

Tests : `tests/Feature/CleanLegacyHtmlTextTest.php` (6 tests — nettoyage des 4 colonnes ciblées, texte déjà propre laissé inchangé, `--dry-run` n'écrit rien, absence de tout effet de bord observer).

Exécutée une fois sur l'environnement de développement (1 123 + 251 + 4 392 + 6 082 lignes nettoyées) — **à rejouer une fois en production** après déploiement (une seule fois, idempotente : rejouer ne change plus rien pour les lignes déjà nettoyées).

## 30. Sliders non cliquables (URL affichée comme titre) + icônes de catégories génériques (11/09/2026, demande client)

Signalé par le client avec une capture d'écran de la homepage : (1) un slide affichait littéralement l'URL cible en gros titre (`https://lescale-tournefeuille.fr/les_spectacles/valseavecw/`, barré en rouge par le client), sans être réellement cliquable ; (2) les 8 catégories de la section "Catégories populaires" affichaient toutes la même icône générique (cercle vide).

### 1. Sliders : l'URL cible vivait dans `title`, pas dans `link_url`

**Cause** (`app/Console/Commands/Migration/MigrateSliders.php`) : sur la quasi-totalité des lignes réelles (129/134 en développement), les opérateurs du back-office legacy ont saisi l'URL cible directement dans `t_sliders.nom` (mappé vers `title`, affiché en gros sur le slide) au lieu de `t_sliders.urlBillboard` (mappé vers `link_url`, resté vide dans ~98 % des cas) — un problème de SAISIE côté legacy, pas un bug de la commande de migration elle-même (le mapping colonne-à-colonne était déjà correct). Conséquence : le slide affichait l'URL en toutes lettres comme titre, et `href="{{ $slide->link_url ?? '#' }}"` retombait sur `#` — le slide n'était même pas cliquable.

**Corrigé à deux niveaux** :
- `MigrateSliders::handle()` : heuristique ajoutée pour toute future ré-exécution — si `nom` ressemble à une URL exploitable (`/^https?:\/\/\S+\.\S+/`) ET `urlBillboard` est vide, l'URL est basculée vers `link_url`, et `client` (le vrai nom lisible, déjà présent en base — ex. "Escale") devient le titre.
- `php artisan content:fix-slider-links` (`--dry-run` disponible) : corrige les sliders déjà migrés en production, même heuristique. Repli sur le nom d'hôte de l'URL (ex. "lescale-tournefeuille.fr") si `client_name` est vide, ou "Slider #id" en tout dernier recours. Les valeurs "URL-like" mais non exploitables (`"https://SLB CONSULTING"`, `"https://"` seul — quelques cas isolés, tous inactifs) sont volontairement laissées telles quelles plutôt que de produire un lien cassé. Écrit via le query builder (même raison qu'au §29 : `Slider` implémente `HasCloudflarePurgeUrls`).
- `resources/views/components/site/hero-slider.blade.php` : `target="_blank" rel="noopener"` ajouté sur le lien du slide (manquant jusqu'ici), conditionné à la présence d'un `link_url` réel.

Résultat mesuré : 129/134 sliders corrigés en développement, 5 laissés en l'état (déjà corrects ou non exploitables).

### 2. Icônes de catégories : jeu de 39 icônes SVG professionnelles

Aucune catégorie n'avait d'icône renseignée (`categories.icon` NULL partout) — la section "Catégories populaires" de la home (`HomeController` : les 8 premières catégories actives par `order`) retombait systématiquement sur le même cercle générique par défaut (`home.blade.php`).

`php artisan content:seed-category-icons` (`--dry-run` disponible) : génère 39 icônes SVG (style ligne, 24×24, cohérentes avec le style de l'icône générique déjà en place — mêmes conventions `stroke`/`stroke-width`/`stroke-linecap` — couleur `#a63f23`, la couleur `brand-600` du design system), écrites dans `public/images/category-icons/` (asset de design versionné dans le dépôt, comme `public/branding/*` — pas via le disque `storage/app/public` utilisé pour les uploads admin, voir `App\Models\Concerns\ResolvesImageUrl` qui accepte les deux conventions), puis associe chacune des 94 catégories concernées (sur 96) à l'icône la plus pertinente par thème (une icône peut illustrer plusieurs catégories proches — ex. l'icône "food" pour Restaurants/Boucheries/Traiteurs/Gout et saveurs — c'est le fonctionnement normal d'un système d'icônes par thème, pas 96 dessins bespoke). 2 catégories volontairement laissées sans icône (repli sur le cercle générique) : `strip-tease` (aucune icône neutre pertinente) et `jardineries-old` (doublon obsolète de `jardineries`).

Un administrateur reste libre de remplacer l'icône d'une catégorie précise via le champ upload déjà existant (`CategoryResource`) sans toucher au code — cette commande ne fait que poser un jeu de valeurs par défaut cohérent là où il n'y en avait aucun.

Écrit via le query builder (même raison qu'au §29 : `Category` fait partie de `AppServiceProvider::SITEMAP_MODELS`).

Tests : `tests/Feature/FixSliderLinksTest.php` (6 tests), `tests/Feature/SeedCategoryIconsTest.php` (5 tests), `tests/Feature/HomepageTest.php::test_slide_with_a_link_opens_in_a_new_tab`.

## 31. Menu "Publier" global — les 4 dépôts publics n'étaient accessibles que depuis leur propre section (11/09/2026, demande client)

Demande client : *"Où sont accessibles les formulaires que j'avais demandé avant à part 'Déposer une annonce' et 'Proposer un événement'. Les mettre accessible facilement."*

**Constat** : les 4 formulaires de dépôt public (annonce, événement, fiche annuaire §28, actualité §28) avaient chacun un bouton "+" sur leur propre page de section (`/annonces`, `/agenda`, `/annuaire`, `/actualites`) — mais le seul lien présent dans l'en-tête GLOBAL (visible sur toute page du site, y compris la homepage) était le bouton "Déposer une annonce" (`components/site/header.blade.php`), codé en dur pour ce seul formulaire. Les 3 autres n'étaient donc atteignables qu'en naviguant d'abord vers leur section — invisibles depuis la homepage, le cinéma, le contact, etc.

**Fix** : le bouton unique devient un menu déroulant "Publier une annonce" (même mécanisme Alpine.js que le sous-menu "Annuaire" déjà en place — `pt-1` plutôt que `mt-1` pour éviter la zone morte de survol, voir son commentaire) listant les 4 destinations : Déposer une annonce, Proposer un événement, Ajouter mon établissement, Proposer une actualité. Décliné en desktop (menu déroulant au clic/survol) et mobile (section dédiée dans le menu hamburger).

Test : `tests/Feature/PublishMenuTest.php` — vérifie que les 4 liens apparaissent sur `/cinema` (page choisie précisément parce qu'elle n'a aucun rapport avec les 4 formulaires, pour prouver que le menu est bien global et pas seulement présent sur leur propre section).

## 32. Audit UI/UX + SEO/GEO complet — 8 bugs réels corrigés (11/09/2026, demande client)

Demande client : *"Analyse complètement le site et retourne-moi ce qu'il y a à améliorer UI/UX, SEO/GEO et évolution... tu peux y aller pour tout corriger."* Deux audits menés en parallèle (agents dédiés, lecture du code + `curl` en direct sur le site réellement démarré + requêtes SQL réelles), puis chaque bug réel confirmé et corrigé un par un.

### 1. Traductions françaises manquantes (`lang/fr/`)

Laravel 11+ ne fournit plus les fichiers de langue par défaut dans le squelette — sans `lang/fr/`, un visiteur qui se trompait dans un des 5 formulaires publics voyait littéralement `validation.required`/`validation.email` au lieu d'un message en français (constaté en direct sur `/contact`). La pagination Laravel par défaut (jamais publiée/personnalisée) affichait aussi "Go to page 2"/"Showing... of... results" en anglais brut, avec des couleurs `gray-*`/`blue-*`/`dark:*` hors du design system.

**Fix** : `php artisan lang:publish` puis traduction complète de `validation.php`/`pagination.php`/`auth.php`/`passwords.php` (mêmes clés que les fichiers `lang/en/*` de Laravel 12, avec des noms d'attributs français couvrant les 5 formulaires publics) + `lang/fr.json` pour les chaînes "Showing"/"to"/"of"/"results"/"Go to page :page" (recherchées par Laravel hors du système de fichiers `file.key`, via `__()` sans préfixe). Vue de pagination republiée (`resources/views/vendor/pagination/{tailwind,simple-tailwind}.blade.php`) et réécrite avec les tokens `brand-*`/`ink-*` du design system, classes `dark:*` mortes retirées (le site n'a pas de mode sombre).

### 2. Homepage cinéma : films qui ne jouent plus

`HomeController::index()` — `Movie::whereHas('screenings')->latest('release_date')` acceptait n'importe quel film ayant EU une séance un jour, sans jamais vérifier qu'une séance est encore valide aujourd'hui. Vérifié en direct : la home proposait "The Fabelmans" (2022), et cliquer dessus menait à "Aucune séance programmée". `CinemaController::index()` avait déjà le bon filtre (`$q->currentlyValid()`, scope partagé de `Screening`) — jamais réutilisé ici. Fix : une ligne, même scope.

### 3. `og:image`/`twitter:image`/JSON-LD `image` cassés (chemins non résolus/non encodés)

`SeoResolverService::generateImage()` retournait le chemin brut stocké en base (ex. `"news/Laloum & Consuelo.jpg"`, `"movies/as de la jungle.jpg"`) sans jamais le résoudre en URL absolue ni encoder les espaces/caractères spéciaux. Un `<img src>` classique fonctionne quand même (un navigateur ré-encode silencieusement), mais une balise meta contient la valeur BRUTE qu'un crawler externe (réseaux sociaux, Google, moteurs de réponse IA) va chercher telle quelle — vérifié : URL non encodée en échec de connexion, la même encodée en 200. Portée mesurée : **231/233 actualités publiées et la quasi-totalité des films**.

Fix centralisé dans `App\Models\Concerns\ResolvesImageUrl::resolveImageUrlEncoded()` (nouvelle méthode, réutilisée par `SeoResolverService` ET `GenerateSitemap`, point 5 ci-dessous) — résout le chemin comme `resolveImageUrl()` (déjà utilisé partout pour `<img src>`) puis encode chaque segment du chemin, de façon idempotente (décode avant de ré-encoder, ne double-encode jamais une URL déjà propre).

### 4. Titre/description SEO tronqués même quand déjà corrects

`SeoResolverService::resolve()` appliquait `Str::limit()` INCONDITIONNELLEMENT, y compris à un `seo_meta.title`/`description` déjà rédigé à la main et déjà sous les recommandations Google. Vérifié en direct sur la HOME : le titre migré (69 caractères, déjà correct) perdait le mot "Toulouse" une fois retaillé à l'ancienne limite de 60 caractères — la page la plus importante du site affichait un titre amputé de son mot-clé local principal.

Fix : `limitIfNeeded()` ne tronque désormais que ce qui dépasse réellement un plafond raisonnable (70 caractères titre, 165 description — relevé depuis 60/160), personnalisé ou auto-généré. Le test de troncature-en-plein-mot du §25 reste vérifié (juste avec la nouvelle limite), et un nouveau test verrouille qu'un titre déjà sous la limite n'est plus jamais retouché.

### 5. Sitemap sans balises `<image:image>`

Le fichier déclarait le namespace `xmlns:image` mais n'ajoutait jamais aucune image, malgré des milliers de contenus avec photo — opportunité d'indexation Google Images manquée sur tout le catalogue. Fix : `GenerateSitemap` ajoute désormais `->addImage()` (logo pour `Listing`, poster pour `Movie` via `resolveImageUrlEncoded()`, image pour `News`) — 1 146 balises image sur 3 936 URLs après régénération en développement.

### 6. Pagination non auto-canonicalisée

`/annuaire?page=2` (et `/agenda`, `/actualites`, `/annonces`) se déclarait TOUJOURS doublon de la page 1 dans son `<link rel="canonical">` — que ce soit via `url()->current()` (exclut par conception toute query string) ou via un canonical personnalisé résolu pour une page "menu" de catégorie — alors que le contenu de la page 2 est réellement différent (d'autres fiches). Fix, dans `components/layouts/app.blade.php` : si `?page=` est présent SANS `?q=`, le canonical s'auto-référence avec le numéro de page. Volontairement limité à ce cas précis : une recherche paginée (`?q=...&page=2`) continue de canonicaliser vers la page sans filtre — comportement déjà correct (évite d'indexer une infinité de variantes de recherche), non touché.

### 7. Articles d'actualité : copier-coller brut d'email dans `body`

Vérifié en direct sur `/actualites/festival-de-comminges` : le corps de l'article contenait un `<table>` avec styles inline (`max-width: 600px`, `font-family: Lato`), des classes générées par client mail (`x_ydp...`), des attributs `data-ogsc`/`data-olk-copy-source`. Une table figée à 600px dans un conteneur fluide (`max-w-3xl`) provoque un débordement horizontal réel sur mobile. Distinct du nettoyage du §29 (qui porte sur `description`/`short_description`/`excerpt`, explicitement pas `body`, rendu en HTML brut non échappé où de simples entités se décodent déjà correctement — le vrai problème ici est une STRUCTURE de table à retirer, pas des entités).

Fix : `php artisan content:clean-news-email-html` (`--dry-run` disponible) — retire `<table>`/`<style>`/commentaires conditionnels Outlook, reconstruit le contenu en paragraphes `<p>` simples. Portée : 24 articles (16 publiés sur 233, 6,9 %).

### 8. Horaires d'ouverture annuaire : migrés, jamais affichés

`listings.opening_hours` (JSON, clé `legacy_text`) contient une donnée réelle pour 211+ fiches, jamais rendue nulle part (`grep` sur toutes les vues : aucun résultat) — et souffrait du même problème HTML/entités que le §29, non couvert (colonne JSON, pas texte simple). Fix : `content:clean-legacy-html` étendu avec `cleanOpeningHours()` (traitement dédié pour la clé JSON) + affichage ajouté sur `annuaire/show.blade.php` (`whitespace-pre-line`, texte libre — pas de structure jour-par-jour fiable à extraire pour un JSON-LD `openingHoursSpecification`, resterait un projet à part si le client le souhaite).

### Point signalé mais volontairement NON corrigé automatiquement : écarts de date suspects sur l'agenda

L'audit initial soupçonnait un bug du scraper "Le Vent des Signes" sur ~407 événements avec un écart start/end ≥ 300 jours (ex. un "festival" affiché du 14 mai 2026 au 17 mai 2027). **Vérification en base : ce n'est PAS un bug de scraper** — les 407 lignes ont TOUTES `external_ref IS NULL` (jamais issues d'un driver de scraping, qui renseigne toujours ce champ pour la déduplication) ; la plupart sont d'anciens événements migrés (2016-2019). Sur les 10 événements réellement publiés et à venir concernés, tous ont `source = 'manual'` — saisis à la main dans l'admin, très probablement une erreur de sélection d'année sur la date de fin (un vrai mais probable oubli humain, pas un défaut de code). Aucune correction automatique appliquée : sans certitude sur la date réellement voulue par la personne qui a saisi l'événement, réécrire ces dates à l'aveugle risquerait de corrompre une donnée par ailleurs correcte. **À vérifier manuellement par le client/son équipe** — liste des 10 événements concernés fournie séparément.

Tests : `tests/Feature/CleanNewsEmailHtmlTest.php` (4), ajouts dans `SeoAuditFixesTest.php` (titre non tronqué à tort, image encodée, pagination auto-canonicale), `HomepageTest.php` (film sans séance valide exclu de la home), `GenerateSitemapTest.php` (balise image), `CleanLegacyHtmlTextTest.php` (horaires d'ouverture).

## 33. ⚠️ Règle Cloudflare "Cache Everything" héritée de l'ancien site — sessions/CSRF cassés (11/09/2026)

Découvert en testant les correctifs du §32 : `/contact` répondait `cf-cache-status: HIT` malgré `Cache-Control: no-cache, private` envoyé par le serveur d'origine (vérifié en direct via SSH, en contournant Cloudflare) — et se re-cachait quasi instantanément après une purge manuelle. Cloudflare retire systématiquement l'en-tête `Set-Cookie` d'une réponse mise en cache : un visiteur tombant sur une version cachée de `/contact` recevait la page sans jeton de session/CSRF valide, et son formulaire échouait avec "Page Expired" (419) — reproduit et confirmé en direct.

**Cause** : une règle "Cache Rules" (successeur des Page Rules, `phase: http_request_cache_settings`) nommée *"Cache Everything [Template]"*, `expression: "true"` (correspond à TOUTE requête), `edge_ttl.mode: "override_origin"` (ignore délibérément les en-têtes du serveur), TTL 31 jours. Créée le 01/04/2025 — les autres règles du même ruleset référencent toutes des chemins de l'ANCIEN site (`toulouseweb.com/backend/public/slider/*`, `.../news/compressed/*`, `.../api/*`) : cette configuration date du legacy et s'appliquait quand même à toute la refonte, sans lien avec elle.

**Fix** : règle "Cache Everything [Template]" désactivée (`enabled: false`) via l'API Cloudflare (`PATCH /zones/{zone}/rulesets/{id}/rules/{rule}`, jeton API fourni par le client avec permission `zone_settings:edit`) — les autres règles du ruleset (bypass admin, cache images legacy, bypass cinéma/annonces/feed) laissées intactes. Cloudflare respecte désormais les en-têtes envoyés par l'application (déjà corrects : `no-cache, private` sur les pages avec session, `Cache-Control` public sur le contenu statique/public). Vérifié en direct après correctif : `cf-cache-status: DYNAMIC` sur `/`, `/contact`, `/annuaire/deposer`, formulaire de contact fonctionnel de bout en bout (302 + messages d'erreur corrects au lieu de 419).

Aucune modification de code — configuration Cloudflare uniquement. Documenté ici pour qu'un futur repli ne recrée pas cette règle par erreur.

## 34. Suivi des clics (stats admin) ne s'enregistrait jamais + filtrage par date (12/09/2026, demande client)

Demande client : *"dans l'admin dashboard, les stats ne semblent pas fonctionner car j'ai navigué sur plusieurs pages et aucun clic [ne s'enregistre] : tous les liens (pages) navigués doivent s'enregistrer dans les stats. Aussi ajoute un filtrage par date."*

### ⚠️ Bug réel trouvé et corrigé : `sendBeacon()` ne peut pas envoyer le jeton CSRF

`resources/js/track-click.js` utilise `navigator.sendBeacon()` en priorité dès qu'il est disponible (la quasi-totalité des navigateurs modernes) — cette API ne permet PAS de définir d'en-tête personnalisé, donc jamais de `X-CSRF-TOKEN`. Le fallback `fetch()` (qui, lui, envoie bien le jeton) n'est utilisé QUE si `sendBeacon` est indisponible, un cas devenu rarissime en 2026. Vérifié en direct sur la vraie production : `POST /track-click` sans jeton CSRF répond **419** — et `sendBeacon` n'expose jamais l'échec au JavaScript (fire-and-forget par conception), donc chaque clic échouait silencieusement, sans la moindre erreur visible où que ce soit (ni dans la console, ni côté serveur au-delà d'un 419 normal). Explique exactement le symptôme signalé.

**Fix** : route `track-click` exemptée de la vérification CSRF (`bootstrap/app.php`, `$middleware->validateCsrfTokens(except: ['track-click'])`) — un choix standard pour ce type d'endpoint "beacon" (comparable à un webhook) : il ne réalise aucune action privilégiée liée à l'identité du visiteur, se contente d'incrémenter un compteur de clics anonyme (IP/session déjà hachées, voir `ClickTrackingService::record()`) ; `throttle:60,1` (déjà en place sur la route) reste la protection contre l'abus.

**Point de vigilance sur les tests** : Laravel désactive TOUJOURS la vérification CSRF pendant les tests automatisés (`VerifyCsrfToken::runningUnitTests()`) — un simple `$this->post('/track-click')` "réussirait" même SANS cette exemption, et ne prouve donc rien. `tests/Feature/ClickTrackingTest.php` vérifie directement que la route figure dans `ValidateCsrfToken::getExcludedPaths()` (la configuration qui compte réellement en production), pas le comportement d'une requête de test.

### Portée réelle du tracking (clarification, pas un second bug)

Le système ne suit QUE les clics sur des éléments explicitement marqués `data-track="type:id:contexte"` (bannières, cartes de contenu, boutons de réservation/site web...) — pas la simple navigation entre pages générales du menu (Annuaire, Agenda...), qui n'est rattachée à aucune entité précise. C'est le comportement voulu depuis l'origine (brief : statistiques par ENTITÉ, pas des pageviews génériques) — une fois le bug CSRF corrigé, cliquer sur une carte actualité/événement/fiche annuaire s'enregistre bien ; naviguer via le menu principal ne l'a jamais été et ne l'est toujours pas, par conception.

### Filtrage par date du dashboard

Les 3 widgets de clics (`ClicksOverview`, `ClicksByTypeChart`, `TopClickedEntities`) utilisaient des fenêtres de dates codées en dur (aujourd'hui/7j/30j pour le premier, toujours 30 jours pour les deux autres) — aucun moyen de choisir une plage personnalisée.

**Fix** : nouveau `App\Filament\Pages\Dashboard` (remplace `Filament\Pages\Dashboard` générique dans `AdminPanelProvider`) implémentant `HasFiltersForm` — un formulaire "Du"/"Au" (`DatePicker`) au-dessus des widgets. `App\Filament\Widgets\Concerns\ResolvesDateFilters` (nouveau trait, partagé par les 3 widgets plutôt que dupliqué) résout `$this->filters['from']`/`['to']` avec repli sur les 30 derniers jours si non renseigné (comportement identique à avant ce correctif quand aucun filtre n'est choisi). `ClicksByTypeChart`/`TopClickedEntities` utilisent désormais cette plage directement ; `ClicksOverview` GARDE ses 3 repères fixes (aujourd'hui/7j/30j — des points de repère habituels, pas ce qu'un filtre est censé faire varier) et ajoute un 4e stat "Clics — période filtrée" reflétant la plage choisie.

Tests : `tests/Feature/ClickTrackingTest.php` (6 tests — exemption CSRF, enregistrement réel d'un clic, validation des champs requis, résolution des dates du filtre avec et sans valeur choisie, rendu du dashboard avec le nouveau formulaire).

## 35. Tri des actualités : homepage + choix de tri sur `/actualites` (12/09/2026, demande client)

Demande client : *"1- sur la homepage, afficher par la date de publication la plus récente. 2- dans la page détaillée /actualites, par défaut trier par ordre de publication la plus récente mais ajoute un choix de tri par date de publication (croissante/décroissante) ou par date des événements (croissante/décroissante)."*

**Vérifié** : la home et `/actualites` triaient déjà par `published_at` décroissant (`HomeController`/`NewsController::renderIndex()`) — confirmé en direct sur `toulouseweb.com` (4 articles homepage dans le bon ordre chronologique de publication). Le point 1 était donc déjà correct ; deux choses restaient réellement à faire :

### ⚠️ Cas limite corrigé : un article sans `published_at` remontait artificiellement en tête

1 actualité publiée sur 234 en production n'a pas de `published_at` renseigné (donnée legacy/saisie manuelle incomplète). `ORDER BY published_at DESC` trie NULL comme la plus petite valeur possible sur MySQL — cet article serait donc systématiquement remonté en TÊTE de la home, peu importe son ancienneté réelle. Fix : `orderByRaw('COALESCE(published_at, created_at) DESC')` (home et tri par défaut de `/actualites`) — repli sur la date de création quand la date de publication n'est pas renseignée.

### Nouveau : choix de tri sur `/actualites`

`NewsController::SORT_OPTIONS` (`published_desc` par défaut, `published_asc`, `event_asc`, `event_desc`) piloté par `?sort=` — menu déroulant ajouté dans `actualites/index.blade.php` (soumission automatique au changement, dans le même formulaire que la recherche `?q=`, qui reste donc préservée). Le tri par "date de l'événement" utilise `start_date` (le champ ajouté le 03/09/2026 pour les actualités-événements, brief "informations pratiques") — les articles SANS date d'événement (la majorité, simples actus) sont explicitement relégués en fin de liste quel que soit le sens choisi (`orderByRaw('start_date IS NULL')` avant le tri principal), jamais mélangés arbitrairement avec de vraies dates.

Aucun changement nécessaire au correctif de canonical de pagination du §32 : `?sort=` seul continue de canonicaliser vers `/actualites` (comportement déjà correct de `url()->current()`, qui exclut toute query string) — seul `?page=` a un traitement spécial.

Tests : `tests/Feature/PublicFormsAndNewsTest.php` (tri par défaut, tri explicite ancien→récent, tri par date d'événement croissante/décroissante avec articles sans date relégués en fin, valeur de tri invalide silencieusement ignorée), `tests/Feature/HomepageTest.php` (tri par défaut de la home, article sans `published_at` ne remonte plus en tête).

## 36. Newsletter — inscription, brouillons automatiques, envoi test/GO, reprise historique (12/09/2026, demande client)

Demande client (verbatim) : *"dans le front et dans le backend, ajoute un newsletter [...] en front, une section dans la homepage pour s'inscrire à la newsletter [...] toute personne s'inscrivant dans la page contact s'inscrit automatiquement aussi à la newsletter [...] dans l'admin, permettre de créer et d'envoyer un newsletter [...] pour toutes entités créées dans l'admin, envoyer automatiquement un newsletter [...] les annuaires à chaque publication, les actualités à chaque publication, les agendas/théâtres/cinémas [...] les changements dans les scrapings, les annonces à chaque publication [...] reprendre `toulouseweb_old.t_contacts` [...]. Important : N'envoie pas à tout le monde mais à moi seulement d'abord pour validation 'rado.rakotoarivelo@amws.space'. [...] Je donnerai le GO pour publier à tous les contacts seulement après ma validation."*

### Garde-fou central : `services.newsletter.sending_enabled`

Toute la conception tourne autour d'UNE règle imposée par le client : tant que `NEWSLETTER_SENDING_ENABLED` (config/services.php, `.env`) reste à `false` (valeur par défaut), **aucun email ne peut atteindre un vrai abonné**, ni depuis l'admin ni depuis un déclenchement automatique. `App\Services\Newsletter\NewsletterSender::sendToAll()` lève une `RuntimeException` si ce flag est faux — l'action Filament "Envoyer à tous les abonnés" (`NewsletterResource`) l'attrape et affiche une notification explicite plutôt que d'échouer silencieusement. Seule `sendTest()` reste toujours disponible, et n'envoie JAMAIS qu'aux adresses de `NEWSLETTER_TEST_RECIPIENTS` (`rado.rakotoarivelo@amws.space` par défaut) — jamais aux abonnés réels, même si `sending_enabled` est vrai. Double sécurité testée explicitement (`tests/Feature/NewsletterTest.php`) : Cloudflare/Google Indexing avaient déjà ce même schéma "désactivé par défaut + double vérification" (voir §17/§20) — appliqué ici pour une raison différente (validation éditoriale du client), pas technique.

### Modèles

- `newsletter_subscribers` (App\Models\NewsletterSubscriber) : email (unique), nom, statut (`active`/`unsubscribed`), origine (`homepage`/`contact_form`/`legacy_import`/`admin`), jeton de désinscription à usage web (`unsubscribe_token`, généré à la création), `legacy_id` (idempotence de l'import historique).
- `newsletters` (App\Models\Newsletter) : sujet, texte d'aperçu, corps HTML (RichEditor Filament), statut (`draft`/`sent`), `trigger_type` (`manual`/`listing_published`/`news_published`/`classified_published`/`scraping_digest`), lien polymorphe optionnel vers la fiche à l'origine (`triggerable`), compteurs/horodatages d'envoi.

### Front : inscription homepage + inscription implicite via le contact

- Section dédiée sur la home (`resources/views/home.blade.php`, avant le CTA "Déposer une annonce") — formulaire email + honeypot, POST `/newsletter/inscription` (`NewsletterSubscriptionController::store`, throttle 5/min). Réactive un abonné désinscrit (volonté explicite du visiteur qui remplit à nouveau le formulaire).
- `ContactController::store()` appelle `NewsletterSubscriber::subscribeEmail(...)` sur CHAQUE soumission du formulaire de contact (demande client explicite, aucune case à cocher) — inscription IMPLICITE : contrairement au formulaire newsletter direct, elle ne réactive JAMAIS un email déjà désinscrit (respecte un choix de désabonnement antérieur).
- Désinscription en un clic : `GET /newsletter/desinscription/{token}` (`resources/views/newsletter/unsubscribed.blade.php`), lien inséré en pied de chaque email envoyé (`resources/views/emails/newsletter.blade.php`).

### Admin : `NewsletterResource` + `NewsletterSubscriberResource`

Groupe de navigation "Newsletter". `NewsletterResource` : formulaire (sujet, aperçu, corps RichEditor), actions "Envoyer un test" (toujours active, affiche les adresses de test avant confirmation) et "Envoyer à tous les abonnés" (affiche le nombre réel d'abonnés actifs avant confirmation, bloquée par le garde-fou ci-dessus). `NewsletterSubscriberResource` : liste filtrable par statut/origine, action rapide désinscrire/réactiver.

### Brouillons automatiques — jamais d'envoi automatique

`App\Observers\NewsletterDraftObserver` (Listing/News/Classified) crée un **brouillon** à chaque publication (voir `App\Providers\AppServiceProvider::NEWSLETTER_DRAFT_MODELS`). ⚠️ Piège rencontré et corrigé en cours de route : `wasChanged('status')` seul ne détecte pas une création directe en statut "published" (`performInsert()` n'appelle jamais `syncChanges()`) — et `wasRecentlyCreated`, l'alternative évidente, ne convient pas non plus (il reste `true` pour toute la durée de vie de l'objet PHP, y compris lors d'un `update()` ultérieur sur la même instance : un test créant puis modifiant le même `$listing` dans la même requête générait un second brouillon à tort). Fix : deux méthodes séparées, `created()` (une seule fois, juste après l'insertion) et `updated()` (`wasChanged('status')`, jamais vrai sur une simple modification d'une fiche déjà publiée) — voir le docblock de la classe.

`App\Services\Newsletter\ScrapingDigestBuilder` fait de même pour agenda/théâtres (`scrape:events` — les théâtres sont des sources `type=agenda` comme Théâtre de la Cité, pas une catégorie séparée) et cinéma (`scrape:cinema`) : UN brouillon "digest" par exécution (total créés/mis à jour), jamais une ligne par fiche scrapée — un scraping touche potentiellement des centaines de lignes par jour, un email par fiche aurait été un spam massif et non demandé explicitement par le client (contrairement à "chaque publication" pour annuaire/actualités/annonces, un événement unitaire rare). Ces digests sont créés à CHAQUE exécution du WebCron quotidien dès qu'au moins une ligne a changé — l'admin peut supprimer les brouillons sans intérêt éditorial depuis `NewsletterResource`.

Dans tous les cas : uniquement `status = draft`, jamais d'envoi — un administrateur valide/édite/envoie depuis Filament, conformément à la demande explicite du client ("n'envoie à personne d'autre que moi avant mon GO", qui s'applique à toutes les entités).

### Reprise de l'historique `toulouseweb_old.t_contacts`

`php artisan newsletter:import-legacy-contacts` (`App\Console\Commands\Migration\ImportLegacyNewsletterContacts`) — PAS le même choix que `migrate:contacts` (qui avait explicitement écarté `t_contacts` comme historique de messagerie obsolète, voir §10) : ici on ne reprend QUE l'email, comme point de départ d'une liste de diffusion. 1885 lignes legacy (2001-2014), dédoublonnées par email (de nombreuses personnes ont écrit plusieurs fois) : **1644 abonnés créés, 241 lignes ignorées** (email absent/invalide ou doublon) lors de l'exécution locale du 12/09/2026. Idempotent (`legacy_id` unique) — vérifié par un second lancement local (0 création, 1885 ignorées).

### Première campagne : annonce de la refonte

`php artisan newsletter:seed-relaunch` crée le brouillon "ToulouseWeb fait peau neuve" (contenu dans `resources/views/emails/partials/relaunch-announcement.blade.php`). Conformément à la demande client, **seul un envoi de test à `rado.rakotoarivelo@amws.space` a été effectué** (via l'action Filament "Envoyer un test") — aucun envoi aux 1644 abonnés importés tant que le client n'a pas donné son GO explicite (`NEWSLETTER_SENDING_ENABLED` reste `false` en production jusqu'à nouvel ordre).

Tests : `tests/Feature/NewsletterTest.php` (16 tests — inscription homepage, non-duplication, réactivation, honeypot, désinscription/jeton invalide, inscription implicite contact + non-réactivation d'un désinscrit, brouillon auto sur publication Listing/News/Classified, pas de second brouillon sur simple édition, digest de scraping conditionnel, envoi test limité aux adresses configurées, refus d'envoi général tant que le flag est désactivé, envoi en file limité aux abonnés actifs une fois activé), `tests/Feature/HomepageTest.php` (présence du formulaire).

## 37. ⚠️ Newsletter jamais livrée en test — la boîte transactionnelle Infomaniak ne convient pas au contenu de type newsletter (14/09/2026)

Suite au §36 : le premier email de test envoyé à `rado.rakotoarivelo@amws.space` via `contact@toulouseweb.com` (boîte SMTP Infomaniak, celle utilisée pour toutes les notifications admin) n'est **jamais arrivé** — ni dans la boîte réelle, ni chez un service neutre indépendant ([mail-tester.com](https://www.mail-tester.com)) utilisé pour objectiver le diagnostic (aucune réception après 4+ minutes, deux tentatives).

### Diagnostic

- **Écarté** : un problème DNS — SPF (`spf.infomaniak.ch`), DKIM (sélecteur `20250326._domainkey`, retrouvé après coup, mon premier essai avait juste testé les mauvais noms de sélecteur) et DMARC (`p=reject`, mais avec alignement SPF valide) sont tous corrects.
- **Écarté** : un bug de code — aucune exception, aucune ligne d'erreur dans `storage/logs/laravel.log` sur aucune des tentatives ; `Mail::send()` rend la main normalement (accepté par le serveur SMTP d'Infomaniak).
- **Confirmé** : le même jour, une notification admin ("Nouveau message de contact", déclenchée par une vraie soumission du formulaire à 8h) envoyée par **cette même boîte** est bien arrivée normalement chez le client.

Conclusion : le mail transactionnel simple passe, mais un contenu de type newsletter (mise en page riche, liste à puces, bouton d'action) envoyé depuis une boîte mail mutualisée classique est **silencieusement filtré/retenu** — comportement typique d'un hébergement mutualisé conçu pour du mail transactionnel bas volume, pas pour de l'emailing. Indice confirmant cette lecture : le SPF de `toulouseweb.com` autorise déjà `spf.sendinblue.com` — Brevo (ex-Sendinblue) servait déjà, du temps de l'ancien site, de canal dédié à l'envoi de newsletters, séparément de la boîte de contact.

### Fix : mailer Brevo dédié, uniquement pour les newsletters

`config/mail.php` — nouveau mailer `brevo` (transport `smtp`, `smtp-relay.brevo.com:587`, identifiants `BREVO_USER`/`BREVO_PWD` fournis par le client). `App\Mail\NewsletterMail` force cet mailer dans son constructeur (`$this->mailer('brevo')`) — **uniquement** les newsletters basculent sur ce canal ; `App\Mail\AdminNotification` (notifications de modération) reste sur `MAIL_MAILER=smtp` (boîte Infomaniak), qui fonctionne très bien pour ce type d'usage transactionnel et n'a aucune raison de changer.

Vérifié en local et en production : un envoi de test via le mailer `brevo` s'exécute sans erreur (`Mail::send()` retourne normalement, `storage/logs/laravel.log` ne montre aucune exception). ⚠️ **Non résolu au 14/09/2026** : le test envoyé en production vers `rado.rakotoarivelo@amws.space` via Brevo n'est toujours pas arrivé (ni en boîte de réception, ni en spam) après plusieurs minutes — un test parallèle vers mail-tester.com n'a lui non plus rien reçu, mais ce canal de test est probablement filtré volontairement par les ESP (anti-abus) et n'est donc pas concluant. Le sujet reste ouvert : la piste envisagée est un filtrage spécifique côté Microsoft 365 du tenant `amws.space` (quarantaine ou règle de flux mail), à vérifier côté client (`security.microsoft.com` > Revue > Quarantaine) ou via un test vers une adresse non-Microsoft — aucune conclusion définitive à ce stade.

## 38. Affiches des films sur les pages salle + Google Analytics tombé à 0 (14/09/2026, demande client)

### Affiches sur `/cinema/salles/{slug}`

Demande client : *"dans cinema pour toutes les salles [...], ajoute l'image de chaque film en bas de chaque titre et dans une colonne gauche des horaires pour que ça soit plus attirante."* `resources/views/cinema/salle.blade.php` : chaque film affiche maintenant son affiche (`Movie::poster_url`, déjà utilisé ailleurs — homepage, sitemap) sous son titre, dans une colonne à droite (largeur fixe, `sm:w-32`) ; les horaires occupent la colonne large à gauche (`sm:flex-1`). Sans affiche renseignée (film scrapé sans poster capturé), aucune balise `<img>` orpheline n'est rendue. Empile normalement en une seule colonne sur mobile.

Tests : `tests/Feature/PublicContentPagesTest.php::test_cinema_salle_page_shows_each_movie_poster` (affiche présente pour un film qui en a une, page sans erreur pour un film sans affiche).

### ⚠️ Bug réel trouvé et corrigé : Google Analytics n'a jamais été configuré sur la refonte

Demande client : *"vérifie car google analytics est tombé à 0."* Diagnostic en base de production : `site_settings.google_analytics_id` était **`NULL`** — la balise `gtag.js` (`resources/views/components/layouts/app.blade.php`, conditionnée par ce champ) ne s'est donc jamais affichée sur AUCUNE page depuis la bascule DNS vers la refonte. Ce n'est pas "tombé à 0" au sens d'une perte de données : le tracking n'a simplement jamais été réactivé après la migration (le champ `google_analytics_id` est une donnée de configuration du nouveau site, pas une colonne migrée depuis `toulouseweb_old`).

Identifiant retrouvé dans l'ancien code source (`old/client-app/plugins/analytics.js`, plugin Nuxt `vue-gtag`) : **`G-N2PLZW2FJL`**. Renseigné dans `site_settings.google_analytics_id` (local + production) — le tracking est donc de nouveau actif sur toutes les pages à partir de ce correctif.

Second point signalé par le client (fichiers `google...html` à la racine) : deux fichiers de vérification Search Console existaient bien du temps de l'ancien site (`old/client-app/google01855af25646e5c0.html`, `google791424ce5f7484f7.html`) mais avaient été perdus — ils vivaient à la racine du serveur de production, **hors du dépôt git**, et le déploiement CI/CD (`rsync --delete`, voir `.github/workflows/deploy.yml`) les supprimait silencieusement à chaque déploiement depuis la mise en place du CI/CD (§26). Recopiés dans `public/` (donc désormais suivis par git, livrés à chaque déploiement, jamais supprimés par `--delete`).

Tests : `tests/Feature/PublicContentPagesTest.php::test_google_site_verification_files_are_present_in_public` (garde contre une future suppression accidentelle — test de fichier, pas HTTP : le noyau de test Laravel ne reproduit pas le court-circuit "fichier statique servi directement" d'Apache).

## 39. Newsletter test toujours pas reçue via Brevo — mauvais identifiant SMTP + domaine/expéditeur non vérifiés (14/09/2026)

Suite au §37 : même après bascule sur le mailer `brevo`, le test envoyé à `rado.rakotoarivelo@amws.space` n'était toujours pas reçu. Deux causes cumulées, identifiées par le client directement dans son compte Brevo :

1. **Domaine et expéditeur non vérifiés** : `toulouseweb.com` et l'adresse `contact@toulouseweb.com` n'étaient pas marqués "Verified" côté Brevo — un compte Brevo peut accepter la connexion SMTP d'un expéditeur non vérifié sans erreur immédiate, mais retient/rejette le message en aval. Résolu côté client (validation dans l'interface Brevo).
2. **Mauvais identifiant SMTP** : `config/mail.php` utilisait `BREVO_USER`/`BREVO_PWD` (email + mot de passe du COMPTE Brevo) — Brevo exige en réalité une **clé SMTP dédiée** (préfixe `xsmtpsib-`, générée dans Brevo > SMTP & API > SMTP), distincte du mot de passe de connexion au site. Le mailer `brevo` utilise maintenant `BREVO_SMTP_LOGIN`/`BREVO_SMTP_KEY` (repli sur `BREVO_USER`/`BREVO_PWD` si absents, pour ne pas casser une config existante).

Aucune des deux causes ne générait d'erreur exploitable côté Laravel (`Mail::send()` rendait la main normalement dans tous les cas) — la seule façon de les détecter a été de vérifier directement l'état du compte Brevo.

## 40. ⚠️ Le vrai bug : les newsletters de test n'étaient jamais réellement envoyées (mises en file, jamais traitées) (14/09/2026)

Après avoir bâti l'API Brevo (transport `App\Mail\Transport\BrevoApiTransport`, `POST /v3/smtp/email` — préféré au relais SMTP Brevo du §37/§39, qui échouait silencieusement sans jamais indiquer la vraie cause), un test de diagnostic a révélé la cause racine de **tous** les échecs de livraison précédents (Infomaniak direct, SMTP Brevo, API Brevo) : `SELECT * FROM jobs` en production montrait plusieurs jobs `App\Mail\NewsletterMail` avec `attempts = 0`, jamais traités.

### Cause : `Mail::to(...)->send(...)` MET TOUJOURS EN FILE un mailable `ShouldQueue`

`App\Mail\NewsletterMail` implémente `ShouldQueue` (choix voulu, voir son docblock — un envoi à des milliers d'abonnés doit passer par la file). Ce qui n'avait pas été anticipé : `Illuminate\Mail\Mailer::sendMailable()` (le code réellement exécuté par `Mail::to(...)->send($mailable)`) contient :

```php
return $mailable instanceof ShouldQueue
    ? $mailable->mailer($this->name)->queue($this->queue)
    : $mailable->mailer($this->name)->send($this);
```

Autrement dit : **`->send()` sur un mailable `ShouldQueue` le met en file, exactement comme `->queue()`** — ce n'est PAS un envoi synchrone, contrairement à l'intuition (et contrairement à ce que suggérait le docblock originel de `NewsletterSender::sendTest()`, qui affirmait à tort un envoi synchrone). Résultat concret : chaque appel à `NewsletterSender::sendTest()` mettait simplement un job en base — et comme rien ne déclenchait `queue:work` entre chaque test (le WebCron quotidien n'était jamais tombé pile au bon moment), ces jobs restaient éternellement en attente. Aucune des pistes explorées précédemment (DMARC, DKIM, sender non vérifié Brevo, mauvaise clé SMTP) n'était donc la vraie cause de la non-réception — toutes ces pistes étaient réelles et corrigées à juste titre, mais **aucun envoi n'avait jamais été réellement tenté**.

Seule `Mailer::sendNow()` envoie réellement de façon synchrone, quel que soit `ShouldQueue` :
```php
return $mailable instanceof MailableContract
    ? $mailable->mailer($this->name)->send($this)
    : $this->send($mailable, $data, $callback);
```

### Second effet de bord découvert au passage : le mailer choisi dans le constructeur du Mailable est ignoré

`App\Mail\NewsletterMail` appelait `$this->mailer('brevo')` dans son propre constructeur, en pensant forcer le mailer utilisé. **Sans effet** : `$mailable->mailer($this->name)` (visible dans les extraits ci-dessus, où `$this` est le `Mailer` PAR LEQUEL `Mail::to()` a été appelé, ex. le mailer par défaut `smtp`) écrase TOUJOURS ce choix avant que `Mailable::send()`/`queue()` ne s'exécute — que ce soit via `send()`, `sendNow()` ou `queue()`. Le seul moyen fiable de router vers un mailer précis est de le choisir **en amont**, à l'appel : `Mail::mailer('brevo')->to($email)->sendNow(...)`.

### Fix

- `App\Mail\NewsletterMail` : suppression du `$this->mailer('brevo')` inefficace dans le constructeur (voir son docblock mis à jour).
- `App\Services\Newsletter\NewsletterSender` : `sendTest()` utilise maintenant `Mail::mailer('brevo')->to($email)->sendNow(...)` (synchrone, garanti) ; `sendToAll()` utilise `Mail::mailer('brevo')->to($subscriber->email)->queue(...)` (explicite, plutôt que de compter sur le comportement implicite de `->send()`).
- 3 jobs `NewsletterMail` fantômes (jamais traités, construits sous l'ancien code) supprimés de la table `jobs` en production.

Tests : `tests/Feature/BrevoApiTransportTest.php::test_send_test_makes_an_immediate_http_call_not_a_queued_job` (garde-fou explicite : `sendTest()` doit produire une requête HTTP immédiate, `jobs` doit rester à 0) ; `tests/Feature/NewsletterTest.php::test_send_test_only_reaches_the_configured_test_recipients` (mis à jour : `assertSent`/`assertNothingQueued`, plus `assertQueued` comme avant — ce dernier aurait laissé passer la régression sans la détecter).

## 41. ⚠️ Le déploiement du §40 a échoué en CI/CD (BREVO_API_KEY absent) — passait en local, masqué par le vrai `.env`

Le déploiement du commit du §40 a échoué à l'étape "Suite de tests" (confirmé via l'API GitHub Actions, `conclusion: failure` — le déploiement proprement dit ne s'est donc jamais exécuté, contrairement à un déploiement réussi). Reproduit en local en simulant l'environnement CI exact (`.env.example` + `artisan key:generate`, comme le fait `.github/workflows/deploy.yml`, au lieu du `.env` local qui contient les vraies clés) :

```
TypeError: App\Mail\Transport\BrevoApiTransport::__construct():
Argument #1 ($apiKey) must be of type string, null given
```

Cause : `BREVO_API_KEY` n'est jamais renseigné dans `.env.example` (ni dans `phpunit.xml`) — en local, le `.env` réel (avec la vraie clé) masquait complètement le problème ; en CI, l'environnement repart toujours d'un `.env` vierge, donc `config('mail.mailers.brevo.key')` vaut `null`, ce qui faisait planter le constructeur de `BrevoApiTransport` (paramètre `string $apiKey` non nullable) dès que `Mail::mailer('brevo')` était résolu — y compris pendant `NewsletterTest`/`BrevoApiTransportTest`, qui n'avaient jamais été exécutés dans cette configuration avant ce déploiement.

Fix : `$apiKey` rendu nullable (une clé absente/invalide échoue proprement à l'envoi réel, via `TransportException`, jamais silencieusement) + `BREVO_API_KEY`/`BREVO_SENDER_EMAIL`/`BREVO_SENDER_NAME` ajoutés à `phpunit.xml` (valeurs fictives, `Http::fake()` empêche tout appel réseau réel dans les tests concernés) — reproduit et vérifié en local avec un `.env` vierge avant nouveau déploiement.

**Leçon retenue** : pour toute nouvelle variable d'environnement introduite par du code applicatif (pas seulement les secrets de service), vérifier `.env.example`/`phpunit.xml` ET tester avec un `.env` vierge avant de pousser — un `.env` local déjà rempli de vraies valeurs masque ce type de régression jusqu'au déploiement.

## 41. ⚠️ Navigation cinéma non suivie dans les stats admin (15/09/2026, demande client)

Demande client : *"Verifie les cinémas car j'ai navigué dessus et ça n'apparait pas dans les stats du dashboard de l'admin. Il faut que les salles, films, ... soient tous inclus dans le dashboard. Ainsi que tous les autres entités (annonces, spectacles...)."*

### Audit du suivi de clics existant

`ClicksByTypeChart`/`TopClickedEntities` (widgets du dashboard) et `ClickTrackingService` sont entièrement génériques — aucune liste blanche de types, aucun filtre qui exclurait un type d'entité particulier. "Annonces" (`classified`) et "spectacles" (catégorie du module Agenda, type `event`) étaient déjà correctement suivis partout (listing, fiche, éléments liés, tel/email/site). Le vrai problème était localisé au module cinéma :

### ⚠️ Deux bugs réels trouvés et corrigés

1. **`/cinema` (index)** : les pastilles de salles (`<a href="/cinema/salles/{slug}">`) n'avaient **aucun** `data-track` — naviguer vers une salle depuis la liste des cinémas n'était jamais enregistré.
2. **`/cinema/salles/{slug}`** : le titre du film et son affiche (ajoutés au §38, 14/09/2026) n'avaient pas non plus de `data-track` — un oubli lors de ce correctif précédent, la même logique de suivi que le reste du site (`data-track="type:id:contexte"`) n'avait pas été reprise sur ces deux nouveaux liens.

Fix : `data-track="cinema:{id}:cinema_listing"` sur les pastilles de salle, `data-track="movie:{id}:cinema_salle"` sur le titre et l'affiche du film (`resources/views/cinema/index.blade.php`, `cinema/salle.blade.php`).

### Second problème (plus discret) : libellés génériques pour `cinema`/`screening_time`

`App\Services\Stats\EntityLabelResolver::MAP` ne connaissait ni `cinema` (salle, déjà utilisé par les cartes "Autres salles" depuis le début) ni `screening_time` (clic "réserver" sur un horaire) — ces clics étaient bien enregistrés dans `click_events`, mais s'affichaient dans les widgets avec un libellé générique ("Cinema #5", "Screening_time #42") au lieu du vrai nom de la salle ou du film — facile à confondre avec une absence totale de données. Ajout de `cinema` à `MAP` (résolution simple, comme les autres types) et d'un cas spécial pour `screening_time` (pas de colonne "titre" propre — résolu via ses relations `Screening -> Movie`/`Cinema`, ex. *"Le Comte de Toulouse — Gaumont Wilson"*).

Tests : `tests/Feature/EntityLabelResolverTest.php` (+2 : résolution `cinema`, résolution `screening_time` via relations + repli générique), `tests/Feature/PublicContentPagesTest.php::test_cinema_pages_track_navigation_to_salles_and_movies` (présence des `data-track` sur les deux liens corrigés).

## 42. ⚠️ Photo d'annonce visible en admin mais absente du front (15/09/2026, demande client)

Demande client (avec URL précise) : *"pour les annonces, [...] il y a une image uploadée par l'utilisateur visible dans l'admin, mais ne s'affiche pas sur le front."*

Vérifié en production (`diagnostics-immobiliers-dpe`) : la photo existe bien (`getMedia('photos')` renvoie 1 fichier, l'URL de stockage répond en `200`) — le problème n'est ni l'upload, ni le stockage, ni un lien cassé. **Aucune vue publique n'affichait jamais `getMedia('photos')`/`getFirstMediaUrl('photos')`** : `annonces/show.blade.php` (fiche détaillée), `annonces/index.blade.php` (liste), les annonces apparentées (fiche + liste) et la section "Petites annonces" de la homepage — nulle part la photo n'était référencée, alors que l'admin (`SpatieMediaLibraryFileUpload`, jusqu'à 8 photos) permet bel et bien l'upload depuis toujours.

Fix : galerie photo sur la fiche détaillée (`annonces/show.blade.php`, toutes les photos de la collection, cliquables vers la taille originale), vignette sur les cartes (`x-ui.card :image=`) partout ailleurs (liste, apparentées, homepage) — même composant/même repli (icône générique) que les autres types de contenu du site.

Tests : `tests/Feature/PublicFormsAndNewsTest.php` (+2 : photo uploadée affichée sur la fiche, absence de photo n'affiche rien de cassé).

## 43. ⚠️ URGENT — Sitemap en production avec des URLs localhost:8000 (15/09/2026)

Demande client (urgent) : *"les domaines dans le sitemap sont devenus localhost:8000 au lieu de toulouseweb.com. Il faut fixer définitivement en prod. À revalider le sitemap sur GSC aussi."*

### Diagnostic

Vérifié en production : `.env` (`APP_URL=https://toulouseweb.com`) et le cache de config (`bootstrap/cache/config.php`, `'url' => 'https://toulouseweb.com'`) étaient tous les deux CORRECTS — pourtant `public/sitemap.xml` contenait des `<loc>http://localhost:8000/...</loc>`. Reproduit en isolant la cause : `php artisan sitemap:generate` en SSH pur (CLI, aucune requête HTTP liée) régénère immédiatement un sitemap correct.

**Cause réelle** : `sitemap:generate` construit ses URLs via `url()` (voir `vendor/spatie/laravel-sitemap`, `resources/views/url.blade.php` : `{{ url($tag->url) }}`). Sans `URL::forceRootUrl()`, Laravel base `url()`/`route()` sur le **Host de la requête HTTP en cours** dès qu'une requête est liée au conteneur — pas sur `config('app.url')`, qui ne sert de repli qu'en CLI pur (aucune requête liée). Or `sitemap:generate` est aussi appelé **depuis une requête HTTP** par `App\Console\Commands\RunWebCron`, lui-même déclenché par `GET /webcron/{token}` (`App\Http\Controllers\WebCronController`, voir §27) : si cette requête arrive avec un Host différent du domaine final (ancien domaine de prévisualisation Infomaniak resté actif, requête directe par IP, scan automatisé, etc.), le sitemap hérite de CE host — pas de `toulouseweb.com`. Le comportement dépend donc du Host de la requête qui a déclenché le DERNIER passage du WebCron, pas d'une configuration figée — ce qui explique aussi pourquoi la régénération manuelle en SSH (CLI pur) donnait toujours le bon résultat lors de vérifications précédentes.

⚠️ Ce même mécanisme est aussi un risque de sécurité générique ("Host header poisoning") : sans ce correctif, un client capable d'atteindre `/webcron/{token}` avec un Host arbitraire (le jeton reste la seule protection, voir §27) pourrait faire générer un sitemap avec un domaine de son choix.

### Fix définitif

`App\Providers\AppServiceProvider::boot()` : `URL::forceRootUrl(config('app.url'))` (+ `URL::forceScheme('https')` si `APP_URL` est en `https://`) — force **toute** génération d'URL absolue (sitemap, mais aussi emails, redirections...) à utiliser `APP_URL`, quel que soit le contexte d'appel (HTTP ou CLI) et quel que soit le Host de la requête entrante. Sitemap régénéré manuellement en production juste après le diagnostic (4774 URLs, toutes en `https://toulouseweb.com`) — voir aussi l'action à mener côté Google Search Console (revalidation manuelle du sitemap) ci-dessous.

Tests : `tests/Feature/WebCronTest.php::test_sitemap_generated_via_webcron_always_uses_app_url_never_the_request_host` — envoie volontairement un Host différent de `config('app.url')` (`attacker.example`) lors du déclenchement HTTP du WebCron, vérifie que le sitemap généré ne contient JAMAIS ce Host et contient bien `config('app.url')`.

### ⚠️ Action restante côté client (hors code)

Une fois ce correctif déployé et le sitemap corrigé en production, revalider manuellement le sitemap dans **Google Search Console** (Sitemaps > soumettre à nouveau `https://toulouseweb.com/sitemap.xml`) — Google peut avoir mis en cache la version corrompue (localhost) lors d'une exploration précédente ; une nouvelle soumission force une réexploration immédiate plutôt que d'attendre le prochain passage naturel du robot.

## 44. Vues de page dans les stats + audit complet des clics + nettoyage des emails invalides Brevo (15/09/2026, demande client)

Demande client (3 volets) : *"reverifie tous les clic car je viens de recliquer sur les cinémas, theatres... il n'y a que les annuaires qui sont dans les stats. [...] les pages visitées doivent être dans les stats aussi car ce ne sera pas forcément un clic par lien interne mais un résultat de recherche de google [...]. [...] si possible de récupérer les contacts dans brevo où les mails ne fonctionnent plus."*

### 1. Audit des clics — vérifié, pas de régression trouvée

`click_events` en production contenait bien des lignes `cinema`/`movie`/`screening_time` récentes (§41). Un test en direct (`POST /track-click` via curl, sans navigateur) a créé une nouvelle ligne `cinema` sans erreur, confirmant que la route, le contrôleur et la base fonctionnent normalement à l'instant du test. Le plus probable : une page cinéma restée ouverte dans un onglet depuis avant le déploiement du §41 (donc sans les `data-track` ajoutés), ou un cache navigateur local — pas un bug côté serveur. `ClicksByTypeChart`/`TopClickedEntities` restent entièrement génériques (voir §41), donc dès qu'un clic réel arrive avec un type donné, il apparaît automatiquement, quel que soit le type.

### 2. Nouveau : vues de page (indépendantes des clics)

Un clic (`App\Models\ClickEvent`) ne capte QUE la navigation interne suivie par JS (`track-click.js`) — un visiteur arrivant directement sur une fiche via un résultat Google/Bing, un lien partagé ou un favori n'en génère jamais. Nouvelle table **`page_views`** (`App\Models\PageView`, `App\Services\Stats\PageViewService`), enregistrée côté **serveur** (donc indépendante du JS, des bloqueurs de script, et du point d'entrée réel) directement dans chaque contrôleur de page publique, juste avant le `return view(...)` : home, annuaire (index + fiche), agenda (index + événement), cinéma (index + film + salle), actualités (index + article), annonces (index + fiche), contact.

Table séparée de `click_events` (pas de fusion) : un clic mesure une INTERACTION, une vue mesure une VISITE — les confondre aurait rendu le libellé "Clics" du dashboard trompeur. Réutilise `EntityLabelResolver` (§41) pour les libellés, donc les nouveaux types `event_category`/`news_category`/`classified_category` (pages "menu" de catégorie) y ont aussi été ajoutés. 3 nouveaux widgets miroir des widgets clics existants : `PageViewsOverview`, `PageViewsByTypeChart`, `TopViewedEntities`.

`Controller::recordPageView()` (protégé, mutualisé) enveloppe l'enregistrement dans `rescue()` : un souci d'écriture des stats ne doit **jamais** faire échouer l'affichage réel de la page — vérifié par un test dédié (table `page_views` supprimée en cours de test, la page continue de répondre normalement).

Tests : `tests/Feature/PageViewTrackingTest.php` (8 tests — home sans entité, chaque page de détail avec la bonne entité, page de catégorie agenda, résilience si l'enregistrement échoue), `tests/Feature/AdminDashboardStatsTest.php` (+2 : widgets de vues rendus avec/sans données), `tests/Feature/EntityLabelResolverTest.php` (déjà couvert au §41, complété pour les nouvelles catégories).

### 3. Emails Brevo qui ne fonctionnent plus

Vérifié : l'envoi transactionnel (§40) n'alimente PAS le carnet de contacts Brevo (`GET /v3/contacts` ne montre que le compte lui-même) — les statistiques de délivrabilité (`GET /v3/smtp/statistics/events`) sont la seule donnée exploitable. Sur l'envoi du 14/09/2026 (1648 emails) : **207 hard bounces, 90 soft bounces** (échec temporaire — boîte pleine, timeout — volontairement PAS traité comme invalide), 2 désinscriptions, sur les ~602 déjà traités par Brevo à ce stade (le reste continue d'être traité en arrière-plan par Brevo).

Nouvelle commande `newsletter:sync-brevo-bounces` (`App\Console\Commands\Newsletter\SyncBrevoBounces`) : récupère les événements `hardBounces`/`blocked` (paginé) sur une fenêtre glissante (30 jours par défaut), marque les abonnés correspondants `status = invalid` (nouvelle valeur, distincte de `unsubscribed` — un email mort n'est pas un désabonnement volontaire). `NewsletterSubscriberResource` mis à jour (filtre + badge rouge dédiés). Ces abonnés sont automatiquement exclus des futurs envois (`NewsletterSubscriber::scopeActive()` ne filtre que sur `status = 'active'`, déjà en place). Pensé pour être rejoué après chaque campagne (Brevo continue de rapporter des bounces dans les heures/jours suivant un envoi).

Tests : `tests/Feature/SyncBrevoBouncesTest.php` (3 tests — hard bounce/blocked marqués invalides, soft bounce jamais touché, pagination sur plusieurs pages Brevo).

## 45. Trois coquilles admin (16/09/2026, demande client)

### 1. Libellé "Scraping" peu parlant

Demande client : *"change les libellés 'Scraped' en 'Extracted' ou autre car n'est pas parlant par d'autres admins."* `EventResource` : la colonne "Origine" de la liste des événements affichait la valeur BRUTE non traduite (`scraped`, `manual`...) — contrairement au `<select>` du formulaire, jamais formatée dans le tableau. Fix : `formatStateUsing()` ajouté à la colonne (mêmes libellés que le formulaire), et `'scraped' => 'Scraping'` renommé en `'scraped' => 'Import automatique'` (le mot "Scraping" restait un jargon anglophone peu clair pour un admin non technique).

### 2. Changer le statut directement depuis la liste

Demande client : *"Permettre de changer directement les statuts dans les listings et non pas forcement dans l'édition des fiches (pour toutes les entités confondues)."* Les 4 entités à workflow de modération (Listing/Event/News/Classified) affichaient leur statut en lecture seule (`TextColumn` + badge coloré) — modifiable uniquement en ouvrant la fiche complète. Remplacé par `Tables\Columns\SelectColumn` : menu déroulant directement dans la liste, enregistré immédiatement (sans rechargement de page), avec confirmation ("Statut mis à jour"). Les actions dédiées existantes (ex. "Valider"/"Refuser" de `ClassifiedResource`, qui capturent aussi un motif de refus) restent disponibles en complément, pas remplacées.

Tests : `tests/Feature/AdminInlineStatusEditingTest.php` (4 tests — un par entité, `updateTableColumnState()` en Livewire).

### 3. Dashboard : filtres par type de contenu / élément précis

Demande client : *"dans le dashboard, ajoute toutes les filtrages possible: le rendre en stats et analyse. (exemple: filtre pour les stats par salle de cinéma, filtre par news actifs, filtre par annonce...)"*. Le filtre de dates existant (§33) est complété par 2 nouveaux champs dans `App\Filament\Pages\Dashboard::filtersForm()` :

- **Filtrer par type de contenu** : restreint tous les widgets (clics ET vues de page) à un seul type (ex. "Actualités", "Salles de cinéma"...) — options générées depuis `EntityLabelResolver::typeOptions()` (les mêmes types que la table de correspondance des libellés, donc toujours à jour sans double maintenance).
- **Filtrer par élément précis** : n'apparaît qu'une fois un type choisi (réactif, `Get`/`Set` Filament) — liste chaque élément RÉEL de ce type (ex. le nom de chaque salle de cinéma) via `EntityLabelResolver::entityOptions()`, pour ne voir que les stats d'UNE salle/UNE actualité/UNE annonce précise.

`App\Filament\Widgets\Concerns\ResolvesDateFilters` (déjà partagé par les 6 widgets clics/vues) gagne `filterEntityType()`/`filterEntityId()` — `null` par défaut (aucune restriction, comportement inchangé sans ce filtre). `ClickTrackingService`/`PageViewService::totalCount()/totalsByType()/topEntities()` acceptent ces 2 paramètres optionnels en plus des dates.

Tests : `tests/Feature/DashboardEntityFilterTest.php` (6 tests — narrowing par type seul et par type+élément précis sur les 2 services, options générées par `EntityLabelResolver`, résolution des filtres depuis `$this->filters` par réflexion — même approche que `ClickTrackingTest` pour les dates, non-régression du rendu dashboard).

## 46. Refonte de l'agenda front (18/09/2026, demande client)

Demande client (4 volets) : afficher début ET fin de chaque événement dans la liste ; fusionner calendrier et liste (calendrier "en petit", toujours visible, plus de bascule séparée) ; distinguer chaque catégorie par une couleur (menu + fiches) ; ajouter un filtre par lieu.

### 1. Date de début et de fin sur chaque fiche

Nouvel accessor `Event::eventDateRange()` (même logique que `News::eventDateRange()`, déjà utilisée en inline sur `agenda/show.blade.php`) : *"03 oct. 2026"* seul, ou *"03 oct. 2026 → 05 oct. 2026"* si la fin diffère du début.

### 2. Calendrier fusionné avec la liste

`EventController::renderIndex()` calcule désormais TOUJOURS `$calendarMonth`/`$calendarCounts` (avant : uniquement si `?view=calendar`) — le paramètre `view` et la bascule liste/calendrier ont disparu. `resources/views/agenda/partials/calendar.blade.php` : version compacte (cellules réduites, textes plus petits, navigation par flèches iconographiques) affichée dans une colonne latérale à côté de la liste plutôt qu'en pleine largeur. Cliquer un jour applique `?date=...` exactement comme avant (mécanisme déjà en place, juste rendu accessible sans bascule) — `countEventsByDay()` prend maintenant en compte la catégorie, le lieu ET la recherche texte en cours, pour que les points affichés correspondent vraiment à ce qu'un clic donnerait.

### 3. Couleur par catégorie

`EventCategory.color` existait déjà en base (ColorPicker en admin) et était déjà rempli pour les 25 catégories existantes (reprise du legacy) — mais jamais exploité côté front. Utilisé maintenant : pastille colorée + bordure à l'état actif sur chaque bouton de catégorie du menu, bordure gauche colorée + badge coloré (teinte calculée via `color-mix()` CSS, pas de calcul PHP) sur chaque fiche événement de la liste. Couleur jamais posée en fond plein sur le texte (seulement en accent) pour rester lisible quelle que soit la teinte — certaines catégories legacy ont des couleurs très claires.

⚠️ **Bug réel trouvé et corrigé pendant l'écriture des tests** : `@style(["border-left-color: {$eventCategory->color}" => $eventCategory])` plantait ("Attempt to read property on null") dès qu'un événement n'a AUCUNE catégorie rattachée — Blade évalue l'interpolation de la clé du tableau AVANT de vérifier la condition associée, donc `$eventCategory->color` s'exécutait même quand `$eventCategory` valait `null`. Fix : `$eventCategory?->color` (opérateur null-safe). Un événement sans catégorie est un cas réel (import legacy), ce bug aurait fait planter `/agenda` en production.

`EventCategoryResource` (admin) : `color` passé en `required()` (toutes les catégories existantes en ont déjà une, une nouvelle doit en avoir une dès sa création) avec une valeur par défaut ; colonne de liste remplacée par `Tables\Columns\ColorColumn` (pastille visuelle plutôt que le code couleur brut).

### 4. Filtre par lieu

Nouveau `<select>` "Lieu" dans la colonne latérale, `?area=`. ⚠️ Ne liste PAS tous les lieux (`Area`, ~3845 lignes en production, import legacy brut — déjà documenté comme "impraticable en `<select>`" pour le formulaire de dépôt, voir `EventController::store()`) : uniquement les lieux ayant au moins un événement PUBLIÉ (~7 en production) — un `<select>` de plusieurs milliers d'options aurait été à la fois inutilisable et rempli à 99% de lieux vides.

Tests : `tests/Feature/AgendaFrontRedesignTest.php` (6 tests — date de début/fin affichée, calendrier+liste sans bascule, clic calendrier + catégorie combinés, couleurs pastille/bordure, filtre lieu, exclusion des lieux sans événement), `tests/Feature/PublicContentPagesTest.php` (3 tests existants mis à jour — calendrier toujours visible sans `?view=calendar`, navigation mois sans ce paramètre).

## 47. Audit des scrapings agenda — doublons (19/09/2026, demande client)

Demande client : *"reverifier les scrapings que tout fonctionne bien car il y a des doublons (capture jointe) à corriger."*

### Audit réalisé (production, en direct)

`movies` : 21 exemplaires de "Spider-Man : New Generation" trouvés — **tous créés le 06/09/2026** (jour de la migration legacy), `external_ref` NULL, `legacy_id` différents à chaque fois : artefact de l'import historique (le legacy créait apparemment une fiche film par séance/salle plutôt qu'une fiche unique), pas un bug du scraper actuel. Vérifié : **aucun doublon parmi les films créés par le scraper depuis** (`created_at >= '2026-09-10'`) — le scraper cinéma fonctionne correctement.

`events` : même vérification négative pour la majorité des sources (Toulouse Métropole/OpenAgenda, Théâtre Garonne, Le Vent des Signes...) — les titres qui se répètent plusieurs fois correspondent à de VRAIES occurrences différentes (dates distinctes) d'un même format récurrent (ex. "Visite flash", "Journées européennes du patrimoine" sur plusieurs jours/sites) : pas des doublons, juste un affichage peu distinctif avant le §46 (dates désormais visibles sur chaque fiche).

### ⚠️ Deux bugs réels trouvés et corrigés — `TheatreDeLaCiteDriver`

1. **Sélecteur incomplet** : ne captait que les cartes `.programmation-grid__item--evenements` (rencontres, ateliers, "Bord de scène"...), en ignorant ENTIÈREMENT les vraies pièces de théâtre (`.programmation-grid__item--spectacles`) — vérifié en direct sur theatre-cite.com le 19/09/2026 : 36 "événements" bien récupérés contre **32 spectacles jamais importés**. Sélecteur élargi (`--evenements, --spectacles`).
2. **Titre incomplet pour les créneaux récurrents** : le format "Bord de scène" (rencontre après spectacle, rejoué pour ~15 pièces différentes) porte son vrai nom distinctif dans un élément séparé (`.programmation-grid__item__subtitle`, ex. *"9 minutes 43"*) jamais lu — d'où une quinzaine de fiches toutes titrées identiquement **"Bord de scène"**, strictement indiscernables les unes des autres. C'est très probablement ce que montrait la capture d'écran du client. Fix : concaténation `"{titre} — {sous-titre}"` quand un sous-titre existe (aucun effet sur les cartes normales, qui n'ont pas cet élément).

### ⚠️ Doublons manuel/scrapé — nouvelle commande de nettoyage

Investigation complémentaire (`Le Bijou Comédie Club`, `UNMASKED`...) : des événements saisis À LA MAIN (`source = 'manual'`, `external_ref` NULL, souvent une date sans horaire précis — minuit) coexistent avec la MÊME occurrence désormais correctement SCRAPÉE (`external_ref` renseigné, horaire réel) — les deux lignes s'affichent toutes les deux côté public. **125 cas trouvés en production** le 19/09/2026.

Nouvelle commande `content:dedupe-agenda-manual-entries` (`App\Console\Commands\Migration\DedupeManualAgendaEntries`, `--dry-run` disponible) : supprime (soft delete, récupérable) une ligne manuelle SEULEMENT s'il existe une AUTRE ligne scrapée avec le même titre, le même lieu et le même JOUR (pas la même heure, volontairement, vu l'écart minuit/horaire réel) — critère conservateur : un événement manuel sans jumeau scrapé (lieu sans scraper actif) n'est jamais touché, quelle que soit sa date.

Tests : `tests/Feature/ScrapeEventsTest.php` (+3 : sous-titre concaténé, titre inchangé sans sous-titre, cartes spectacles scrapées), `tests/Feature/DedupeManualAgendaEntriesTest.php` (5 tests — suppression du doublon manuel, événement manuel légitime préservé, lieu différent préservé, dry-run, garde-fou observers).

## 48. Bouton "Voir les événements" (Areas), fusion Casino Barrière, audit complet des 12 scrapers agenda (19/09/2026, demande client)

Demande client (4 volets) : bouton sur `/admin/areas` pour voir les événements d'un lieu ; fusionner les 2 fiches "Casino barrière" en doublon ; vérifier si le scraper de L'Escale fonctionne ; corriger Théâtre Garonne ("Les Gaulois" manquant) ; auditer les 12 scrapers agenda et signaler ceux qui ne retournent aucun événement.

### 1. Bouton "Voir les événements" sur AreaResource

Nouveau filtre `Tables\Filters\SelectFilter::make('area_id')` sur `EventResource` (n'existait pas). `AreaResource` : nouvelle action de ligne `Tables\Actions\Action::make('viewEvents')` avec `->url(fn (Area $record) => EventResource::getUrl('index', ['tableFilters' => ['area_id' => ['value' => $record->id]]]))` — exploite le support natif de Filament pour pré-remplir un filtre de table via l'URL, jamais utilisé ailleurs dans ce projet jusqu'ici. Tests : `tests/Feature/AreaEventsLinkTest.php` (2 tests — URL de l'action, filtrage effectif de la liste).

### 2. Fusion "Casino Théâtre Barrière" (doublon confirmé)

Trouvé en production : 2 lignes `Area` identiques — `casino-theatre-barriere` (#1659, 627 événements, celui référencé par `ScraperSource#29`) et `casino-theatre-barriere-2` (#1969, 117 événements, un doublon d'import legacy). Nouvelle commande générique mais volontairement scopée à une paire à la fois, `content:merge-duplicate-area {keep} {remove}` (`App\Console\Commands\Migration\MergeDuplicateArea`) : réassigne tous les `Event::area_id` (y compris soft-deleted) de `$remove` vers `$keep`, puis supprime `$remove`. `Area` n'a aucune autre relation entrante que `events` (vérifié) — pas d'autre table à réconcilier. La config du scraper (`area_slug: casino-theatre-barriere`) pointait déjà sur la fiche conservée (#1659) : aucun ajustement de scraper nécessaire ici.

⚠️ Pas généralisé à toute la table `areas` : ~3845 lignes importées du legacy contiennent des **centaines** de noms strictement identiques ("Salle des fêtes" ×4, "Place des Tiercerettes" ×4, "Théâtre du Grand Rond" ×3...) — la grande majorité désigne très probablement des lieux DIFFÉRENTS dans des communes différentes partageant un nom générique. Une fusion automatique casserait des lieux légitimes ; seul "Casino Théâtre Barrière" a été confirmé comme un vrai doublon exact (même salle, même scraper, aucun autre signal de différenciation). Un vrai dédoublonnage de masse nécessiterait une comparaison ville/adresse ligne à ligne, hors cadre de cette demande.

Tests : `tests/Feature/MergeDuplicateAreaTest.php` (3 tests — réassignation + suppression, événements soft-deleted inclus, échec propre si un slug n'existe pas).

### 3. Audit des 12 scrapers agenda — qui fonctionne, qui ne fonctionne pas

Vérification en direct (production + fetch live des 12 sites sources) :

| Scraper | État | Détail |
|---|---|---|
| Théâtre de la Cité | ✅ OK | Corrigé au §47. |
| Zénith / Toulouse Métropole (OpenAgenda) | ✅ OK | 96 / 539 événements scrapés récemment. |
| Le Vent des Signes | ✅ OK | 28 événements, activité récente (17/09). |
| Odyssud Blagnac | ✅ OK | 48 événements. |
| Le Bijou | ✅ OK | 51 événements. |
| Aria (Cornebarrieu) | ✅ OK | 18 événements. |
| **L'Escale (Tournefeuille)** | ✅ OK — confirmé fonctionnel | Demande client : vérifié en rappelant directement l'API Ardei-Soft en direct (`ardei-soft.com/tournefeuille/SenousritPGI`) : **76 spectacles retournés**, cohérent avec les 72 événements déjà en base. Rien à corriger. |
| **Théâtre Garonne** | 🔧 CORRIGÉ | Bug réel : le titre était lu sur `.carte--spectacle__title h2`, qui contient en fait le(s) nom(s) d'artiste(s) ("Olivier Martin-Salvan Thomas Blanchard"), pas le titre de la pièce — le vrai titre ("Les Gaulois") est dans un `h3` frère jamais lu. Constaté sur les 29/29 cartes réelles : CE N'ÉTAIT PAS "Les Gaulois" qui manquait, mais TOUS les titres de cette salle qui étaient erronés. Fix : lecture du `h3` au lieu du `h2`. Un ré-scraping (`updateOrCreate` sur le même `external_ref`) corrige automatiquement les titres déjà en base, sans commande de migration séparée. |
| **Théâtre du Grand Rond** | 🔧 CORRIGÉ | Bug réel : `#principal table p strong` (sélecteur de la date, repris du legacy) a disparu du site — confirmé en direct le 19/09/2026. `start_date` était donc toujours `null` → CHAQUE fiche `skipped` : **ce scraper ne créait plus aucun événement**. La date existe toujours mais a été déplacée dans `.col-md-5.bloc_type p strong` (même bloc que l'horaire), en texte libre à 3 formats réels ("Du X au Y ANNÉE", "Du X au Y MOIS ANNÉE", "MOIS1 X et MOIS2 Y ANNÉE") — nouvelle méthode `extractDateRangeFromText()` gérant les 3 cas. |
| **Casino Théâtre Barrière** | ❌ TOUJOURS CASSÉ (déjà documenté) | 0 événement scrapé depuis toujours (627 événements de la fiche = 100% import legacy manuel). Cause connue et déjà documentée dans le docblock du driver : casinosbarriere.com a migré vers un front Nuxt3/Vue3, les cartes spectacle n'ont plus de lien `<a href>` server-side (navigation 100% JS après hydratation) — le HTML brut ne contient donc jamais l'URL de la fiche détail. Piste non explorée : le payload interne `_payload.json` (format `devalue`, pas du JSON standard) contient probablement les données mais nécessiterait un dé-sérialiseur dédié — investigation distincte, plus lourde qu'un correctif de sélecteur CSS. |
| **Les Grands Interprètes** | ❌ TOUJOURS CASSÉ (déjà documenté) | 0 événement scrapé depuis toujours. Le site a intégralement changé de CMS depuis l'écriture du driver (thème WordPress "The Events Calendar", classes `.gt-event-style-4`...) — plus aucune trace des sélecteurs actuels (`.concert-title`, `.fake-link`...). Nécessite une reconstruction complète des sélecteurs contre le nouveau CMS, pas un correctif ponctuel. |

**Bilan** : sur 12 scrapers agenda, 10 fonctionnent (2 corrigés aujourd'hui : Garonne, Grand Rond), 2 restent cassés par changement complet de plateforme côté site source (Casino Barrière, Les Grands Interprètes) — ces deux nécessiteraient chacun un chantier dédié (rétro-ingénierie Nuxt / reconstruction CMS), pas de fix rapide.

Tests : `tests/Feature/Agenda/GaronneScraperTest.php` (fixture mise à jour + 1 nouveau test régression h2/h3), `tests/Feature/Agenda/GrandRondScraperTest.php` (réécrit — fixture fidèle au site réel + 3 tests, un par format de date).

## 49. "Panorama" + semaine cinéma, avis sur les films (19/09/2026, demande client)

Demande client (2 volets) : sur `/cinema`, ajouter entre la liste des salles et la liste des films un titre "Panorama" + la date de la semaine des films en cours (calculée automatiquement) ; ajouter la possibilité de commenter les films (sécurisé), en s'inspirant des bonnes pratiques des sites de cinéma (avis les plus commentés, notes/étoiles).

### 1. "Panorama" — semaine cinéma, PAS la semaine civile

`CinemaController::index()` calcule `weekStart`/`weekEnd`. ⚠️ Piège trouvé pendant l'écriture des tests : l'exemple donné par le client ("du 16 Septembre 2026 au 22 septembre 2026") est un **mercredi à mardi**, pas une semaine civile lundi→dimanche (déjà utilisée par le calendrier agenda, §46) — la France change sa programmation cinéma le mercredi (jour de sortie national des films), ce qui est une convention métier distincte, pas une erreur de l'exemple. Implémenté via `now()->startOfWeek(Carbon::WEDNESDAY)` / `now()->endOfWeek(Carbon::TUESDAY)`. Emplacement retenu après clarification avec le client : H1 + recherche inchangés en haut, bloc "Panorama" + date entre la liste des salles et la grille de films (lecture littérale de la demande, la recherche n'a pas été déplacée).

### 2. Avis sur les films — modération STRICTE, anonyme (comme les annonces)

`MovieComment` (table `movie_comments`, colonnes `author_name`/`rating`/`status` `pending|published|rejected`) existait déjà en base (import legacy) mais était totalement inutilisé : aucune route de soumission publique, aucune UI d'admin pour modérer. Choix client confirmé (AskUserQuestion) : pas de compte visiteur (il n'en existe aucun sur ce site, voir annonces/agenda/annuaire) — soumission anonyme + modération, exactement le pattern `ClassifiedController::store()` :
- Nouvelle colonne `author_email` (migration, jamais affichée publiquement — contact modération uniquement, même logique que `contact_email` sur les annonces).
- `CinemaController::storeComment()` (route `POST /cinema/films/{slug}/avis`, `throttle:5,1`) : honeypot `website`, validation (`rating` entier 1-5, `body` requis, email requis), `status` TOUJOURS forcé à `pending` côté serveur (jamais une valeur envoyée par le visiteur, même piège que `ClassifiedController` — testé explicitement, voir `test_comment_submission_cannot_inject_a_status_field`), notification admin via `AdminNotifier::send(...)`.
- Nouveau `App\Filament\Resources\MovieCommentResource` (nav "Cinéma") : actions Valider/Refuser (pas de `rejection_reason`/`moderated_by`, colonnes absentes de cette table contrairement à `classifieds`), statut modifiable en ligne (`SelectColumn`, même convention que §45), badge de navigation = nombre en attente.
- `Movie::publishedComments()` : relation dédiée (pas un filtre ad hoc) pour permettre `withCount()`/`withAvg()` sans N+1.
- Bonnes pratiques "site de cinéma" (demande explicite, inspiré d'AlloCiné) : note moyenne + nombre d'avis affichés sur la fiche film (`x-ui.star-rating`, nouveau composant, étoiles Unicode) ; section "Les plus commentés" sur `/cinema` (films actuellement à l'affiche ayant au moins un avis publié, triés par nombre d'avis).

⚠️ Portabilité SQLite/MySQL trouvée pendant les tests : `having('published_comments_count', '>', 0)` sur un alias de `withCount()` est accepté par MySQL mais rejeté par SQLite ("HAVING clause on a non-aggregate query", moteur utilisé par la suite de tests) — remplacé par `whereHas('publishedComments')`, strictement équivalent et portable.

Tests : `tests/Feature/MovieCommentsTest.php` (11 tests — soumission pending, anti-injection de statut, honeypot, validation note/email, avis publiés visibles avec leur note, note moyenne affichée, section "Les plus commentés", en-tête Panorama avec la bonne plage de dates), `tests/Feature/MovieCommentModerationTest.php` (5 tests — visibilité avant validation, Valider/Refuser, statut en ligne, badge de navigation).

## 50. Sous-rubriques de l'annuaire introuvables — "Restaurants" (19/09/2026, demande client)

Demande client (retour du propriétaire) : *"remets la rubrique Restaurants dans les menus [...] il y a plusieurs sous rubriques [...] il y avait une rubrique 'restaurant spectacle' [...] Un restaurant spectacle doit être en restaurant spectacle et pas en spectacle [...] OU on crée dans la rubrique 'spectacle' une sous rubrique 'restaurant spectacle'"* — analyse demandée du dossier `old/` pour trancher.

### Root cause réelle : PAS une catégorie manquante, une navigation manquante

Vérifié en production : "Restaurants" (id 70, `is_active=1`) et ses **9 sous-catégories** (Afterwork, ambiance, Brasseries Bistrots, `diner_spectacle`, gastronomie, Guinguettes, Livraison à domicile, Pizzerias, traditionnel) existaient déjà en base — import legacy intact, avec 80 fiches publiées au total sous ces sous-catégories (`diner_spectacle` en a déjà 2 : "Cabaret O Toulouse", etc.). Le lien "Restaurants" est même déjà présent dans le header (`resources/views/components/site/header.blade.php`) et `/annuaire/restaurants` répond bien 200 avec des fiches. **Le vrai problème** : `ListingController::index()`/`annuaire/index.blade.php` n'exposaient QUE les catégories de niveau 0 dans la sidebar — aucune page n'affichait les sous-catégories d'une rubrique. Résultat : impossible de naviguer vers "Restaurant spectacle" (ou n'importe quelle autre sous-rubrique) sans en connaître l'URL exacte à l'avance — d'où le ressenti "la rubrique a disparu du menu", alors que la donnée et la page existaient, seule la navigation manquait.

### Analyse `old/` — précédent historique clair pour la structure

Deux schémas legacy trouvés : `t_category` (structure niveau 0/1/2, reprise telle quelle par le `Category` actuel) et `site_client` (table de fiches restaurant plus ancienne, colonne `cat` en texte libre du type `Restau-diner_spectacle`). Les 6 vraies fiches historiques taguées `Restau-diner_spectacle` (Stardust, Cabaret O Toulouse, Le Citron Bleu, Cabaret le Rex, Le Kalinka, Les 3T café-théâtre) étaient **classées sous Restaurants, jamais sous Spectacles** — précédent qui confirme le choix déjà fait par la migration (`diner_spectacle` a `parent_id` = Restaurants, pas Spectacles) et correspond exactement au raisonnement du propriétaire ("on ne sait pas quel spectacle aller voir un jour donné"). **Aucun changement de structure nécessaire** — la donnée était déjà correctement organisée, juste invisible dans la navigation.

### Corrections apportées

1. **Sous-catégories navigables** (`ListingController::index()` + `annuaire/index.blade.php`) : calcul de `$topCategory` (ancêtre niveau 0, en remontant `parent` récursivement) et `$subCategories` (enfants actifs de ce top, PAS seulement de la catégorie courante — pour rester navigable d'une sous-rubrique à l'autre, ex. rester sur "Restaurants" en passant de "Restaurant spectacle" à "Guinguettes"). Rendu en pastilles cliquables (même style que les pastilles catégorie de l'agenda, §46), sous le H1. La sidebar reste en surbrillance sur le TOP niveau (pas seulement en cas d'égalité exacte) même en naviguant dans une sous-rubrique.
2. **Fil d'ariane complet** : remonte désormais toute la chaîne de parents (`Annuaire > Restaurants > Restaurant spectacle`), au lieu de sauter directement de "Annuaire" à la sous-catégorie sans jamais mentionner "Restaurants" — répond directement au 2e volet de la demande ("pour savoir lequel [spectacle] on clique sur le site" — le chemin de retour vers Restaurants est maintenant explicite).
3. **Libellé "restaurant spectacle"** : la sous-catégorie migrée s'appelait littéralement `diner_spectacle` (valeur technique `site_client.cat` jamais retraduite) — nouvelle commande `content:normalize-restaurant-subcategories` (scopée au parent Restaurants, slugs jamais modifiés) qui corrige ce libellé en "Restaurant spectacle" et au passage les 4 autres libellés bruts du même import (`ambiance`→Ambiance, `gastronomie`→Gastronomie, `specialites`→Spécialités, `traditionnel`→Traditionnel).

Tests : `tests/Feature/AnnuaireSubcategoriesTest.php` (7 tests — pastilles affichées sur la rubrique top et sur une sous-rubrique, filtrage effectif par sous-catégorie, sidebar active sur le parent, fil d'ariane complet, absence de pastilles sur `/annuaire` et sur une rubrique sans enfants), `tests/Feature/NormalizeRestaurantSubcategoryNamesTest.php` (5 tests).

## 51. Chevauchement admin /admin/events + reCAPTCHA v3 sur tous les formulaires publics (21/09/2026, demande client)

### 1. Titre d'événement qui déborde sur la colonne suivante

Capture client : un titre long ("MOUSQUETAIRE, UNE CREATION DU PUY DU FOU...", "Johnny Symphonique Tour") s'affichait sur une seule ligne non coupée, chevauchant visuellement la colonne "Catégories". `EventResource` est le seul admin resource du site à combiner un `TextColumn::make('title')` avec un `->description()` (sous-titre) SANS `->wrap()` — les autres (`ClassifiedResource`, `ListingResource`, `MovieResource`, `NewsResource`) ont des titres simples, moins exposés au même risque. Fix : `->wrap()` ajouté à la colonne `title`.

⚠️ Le 2e élément de la capture (chevauchement dans la colonne date, un "✓" superposé à l'heure) n'a pas pu être reproduit ni expliqué avec certitude par le code (`created_at` est une colonne `dateTime()` toute simple, sans sous-ligne ni icône) — a priori soit un artefact transitoire (indicateur "enregistré" de Filament après un changement de statut en ligne, §45, mal positionné dans un tableau large nécessitant un défilement horizontal), soit un cache navigateur/CDN obsolète. À reconfirmer par le client après un rechargement forcé (Ctrl+Maj+R) ; si le problème persiste, fournir une nouvelle capture ou préciser si ça arrive systématiquement ou seulement juste après avoir changé un statut.

Tests : `tests/Feature/AdminEventsTableLayoutTest.php` (1 test — un titre long produit bien la classe CSS `whitespace-normal`, pas de débordement non coupé).

### 2. reCAPTCHA v3 sur tous les formulaires publics

Demande client : clés reCAPTCHA ajoutées en local, "à mettre en place [...] pour tous les formulaires dans le front". Version confirmée par le client : **v3 invisible** (score 0-1, pas de case à cocher) — en COMPLÉMENT du honeypot déjà présent partout, jamais en remplacement.

- `config/services.php` : bloc `recaptcha` (`site_key`, `secret_key`, `min_score` — 0.5 par défaut).
- Nouvelle règle `App\Rules\Recaptcha(action)` : appelle `siteverify` de Google (`Http::asForm()`), vérifie `success` + `action` (doit correspondre exactement à celui envoyé côté JS) + `score >= min_score`. **Fail-open sur 2 cas volontaires** (jamais bloquer un vrai visiteur) : `secret_key` non configurée (dev local, CI) → no-op silencieux ; API Google injoignable (timeout, panne) → journalisé mais accepté quand même — même philosophie que `AdminNotifier` (une dépendance externe optionnelle ne doit jamais faire perdre une vraie soumission).
- `resources/js/recaptcha.js` (nouveau, même style que `track-click.js`) : délégation d'événement sur tout `<form data-recaptcha-action="...">` — charge `recaptcha/api.js` à la demande (une seule fois), récupère un jeton via `grecaptcha.execute()`, l'injecte dans un champ caché `recaptcha_token`, puis soumet réellement le formulaire. Absent de clé publique (meta `recaptcha-site-key`, injectée dans `<head>` seulement si `services.recaptcha.site_key` est configuré) = formulaires soumis normalement, sans jeton.
- Appliqué aux **7 formulaires publics** du site (tous les `Route::post` sauf `/track-click`, qui n'est pas un formulaire) : contact (`action=contact`), annonces (`annonce`), agenda proposé (`agenda`), actualités proposées (`actualite`), annuaire déposé (`annuaire`), avis film (`movie_comment`, §49), newsletter (`newsletter`). Chaque contrôleur exclut `recaptcha_token` de son `except(...)`/tableau `create()` comme il le fait déjà pour `website` (honeypot) — jamais persisté en base.
- Clés ajoutées en production (21/09/2026, GO client) : `.env` Infomaniak + `config:cache` rebuild. Vérifié en direct : meta `recaptcha-site-key` présente sur les pages publiques.

⚠️ **Bug réel trouvé et corrigé en vérifiant le fonctionnement en production juste après activation** : une soumission `/contact` SANS le champ `recaptcha_token` du tout (testée en direct via `curl`, sans passer par le JS) a été ACCEPTÉE alors qu'elle aurait dû être rejetée. Cause : par défaut, Laravel n'invoque `validate()` d'une règle personnalisée QUE si le champ est présent dans la requête (sauf règle "implicite" comme `required`) — un bot qui omet purement et simplement `recaptcha_token` (plus basique encore que remplir le honeypot) passait intégralement à travers le contrôle. `Illuminate\Contracts\Validation\ImplicitRule` existe pour ce cas mais est lié à l'ancien contrat `Rule` (`passes`/`message`), incompatible avec `ValidationRule` (`validate`/`Closure $fail`) utilisé ici. **Fix retenu** : nouvelle méthode statique `Recaptcha::rules(string $action)` — ajoute `'required'` (règle native Laravel, elle-même implicite) au tableau de règles SEULEMENT quand `services.recaptcha.secret_key` est configurée, suffisant à faire échouer la validation sur un champ absent. Les 7 contrôleurs utilisent maintenant `Recaptcha::rules($action)` au lieu de `[new Recaptcha($action)]` directement.

⚠️ **2e piège trouvé en corrigeant le premier** : dès que le client a ajouté de VRAIES clés dans son `.env` LOCAL (pas encore en `phpunit.xml`), 21 tests ont commencé à échouer d'un coup partout dans la suite (annonces, agenda, actualités...) — `phpunit.xml` ne bloquait explicitement QUE `CLOUDFLARE_CACHE_PURGE_ENABLED`/`GOOGLE_INDEXING_ENABLED`, pas reCAPTCHA, donc les tests héritaient silencieusement de la vraie config locale dès qu'elle existait. Fix : `RECAPTCHA_SITE_KEY`/`RECAPTCHA_SECRET_KEY` vides explicitement ajoutées à `phpunit.xml`, même garde-fou que pour Cloudflare/Google Indexing (documenté juste au-dessus dans le même fichier) — garantit un comportement fail-open dans toute la suite quelle que soit la config locale, sauf dans `RecaptchaTest` qui configure explicitement une clé pour ses propres cas.

Tests : `tests/Feature/RecaptchaTest.php` (12 tests — no-op sans configuration, jeton manquant, **champ entièrement absent de la requête** (le vrai bug), score haut/bas, action différente, échec Google, panne réseau, intégration bout-en-bout sur `/contact` dans les 2 sens).

## 52. 6 corrections front (22/09/2026, demande client, 4 captures)

### 1. Bandeau carousel tronqué sur certaines résolutions

`resources/views/components/site/hero-slider.blade.php` — deux causes cumulées : (a) hauteur fixe en px avec un seul palier entre mobile (320px) et desktop (1024px, 480px) — rien entre les deux, ajout d'un palier `md:` (420px) ; (b) surtout, la légende (titre + nom client) ancrée en bas de boîte n'avait NI limite de lignes NI troncature — un titre admin long débordait par le haut d'une boîte à hauteur fixe coupée par `overflow-hidden`, visible surtout sur la hauteur la plus courte (mobile). Fix : `line-clamp-2` sur le titre, `truncate` sur le nom client, padding réduit sur mobile. Test : `tests/Feature/HomepageTest.php::test_hero_slider_caption_is_clamped_to_prevent_overflow`.

### 2. Pastilles du menu agenda sans fond coloré

`resources/views/agenda/index.blade.php` — le fond teinté (`color-mix(in srgb, {couleur} 15%, white)`) n'existait jusqu'ici QUE sur le badge de chaque fiche événement ; les pastilles du menu n'avaient qu'un petit point de couleur + une bordure. Même formule appliquée aux pastilles du menu (état inactif — l'état actif reste en fond plein comme avant). Test : `AgendaFrontRedesignTest::test_category_menu_pill_has_a_tinted_background_like_the_card_badge`.

### 3. Recherche agenda instantanée (plus de bouton "Filtrer")

Même fichier — `onchange="this.form.submit()"` sur le champ texte ET le `<select>` Lieu, `onkeydown` pour la touche Entrée sur le texte. Bouton "Filtrer" retiré (pas de CSP en place empêchant les attributs `onchange`/`onkeydown` inline — vérifié dans `SecurityHeaders`). Test : `AgendaFrontRedesignTest::test_search_and_area_filter_submit_automatically_without_a_filter_button`.

### 4. Doublons d'agenda + HTML brut affiché en texte

Deux bugs distincts trouvés en creusant la capture ("Camera Obscura" / "Camera Obscura - (Hors-les-murs)", tags `<div>` visibles en texte) :

- **HTML brut non nettoyé** — `AbstractArdeiSoftDriver` (base commune à `EscaleDriver`/`ArdeiDriver`) stockait `$spectacle['txt']` (champ riche de l'API VEL) tel quel dans `description` — jamais un problème pour les AUTRES drivers agenda, qui utilisent tous `DomCrawler::text()` (extraction de texte intrinsèquement sûre), mais cette API JSON ne passe pas par DomCrawler. Affiché ensuite via `{{ }}` (échappement Blade côté `agenda/show.blade.php`, déjà correct/sûr) : les balises s'affichaient donc littéralement en texte visible ("<div><br></div>..."). Nouvelle méthode `cleanRichText()` : convertit les frontières de bloc (`<br>`, `</div>`, `</p>`, `</li>`) en retours à la ligne AVANT de retirer les balises, puis décode les entités HTML restantes. 72 événements de L'Escale + 18 d'Aria concernés en production — un ré-scraping (`updateOrCreate` sur le même `external_ref`) corrige automatiquement les descriptions déjà en base.
- **Doublons manuel/scrapé ratés par correspondance exacte** — `content:dedupe-agenda-manual-entries` (créée le 19/09) ne détectait QUE les titres identiques ; le scraper de L'Escale ajoute parfois un suffixe ("- (Hors-les-murs)") ou tronque différemment. Élargi à une correspondance par PRÉFIXE (`LIKE '{titre}%'`, métacaractères LIKE échappés).
- **Doublons scrapé/scrapé, nouveau cas** — trouvé en creusant "partout" : sur "Toulouse Métropole" (agrégateur OpenAgenda), un même événement est parfois posté plusieurs fois par l'organisateur sous des slugs différents (ex. `cafe-lire-le-petit-cercle-litteraire` ET `...-2972161`) — 16 groupes / 18 lignes en trop en production. Nouvelle commande `content:dedupe-duplicate-events` : regroupe par (titre, lieu, jour), conserve la ligne avec le `external_ref` le plus court (heuristique : le slug "canonique" sans suffixe numérique), supprime le reste.

Tests : `tests/Feature/Agenda/EscaleScraperTest.php` (+1, nettoyage HTML), `tests/Feature/DedupeManualAgendaEntriesTest.php` (+2, correspondance par préfixe), `tests/Feature/DedupeDuplicateEventsTest.php` (nouveau, 6 tests).

### 5. Liens de réservation cinéma désactivés pour les horaires sans occurrence future

`ScreeningTime.weekday` est un jour RÉCURRENT (0-6), pas une date calendaire — "passé" ne peut donc pas se déduire d'une simple comparaison de date, il faut calculer la PROCHAINE occurrence de ce jour et vérifier si elle tombe encore dans la fenêtre de la `Screening` (`end_date`). Nouveau composant partagé `x-cinema.screening-time` (`resources/views/components/cinema/screening-time.blade.php`), utilisé par `cinema/movie.blade.php` ET `cinema/salle.blade.php` (logique dupliquée avant, une seule source maintenant) : lien actif tant qu'une occurrence future existe dans la fenêtre, sinon simple badge non cliquable (grisé). Un horaire déjà passé CETTE semaine mais qui revient la semaine prochaine (toujours dans la fenêtre) reste actif — seule compte la fin de fenêtre, pas l'heure exacte du jour même. Tests : `tests/Feature/CinemaPastScreeningLinksTest.php` (5 tests).

### 6. Description de catégorie annuaire cachée

`annuaire/index.blade.php` affichait `$category->description` en pleine page entre le H1 et les pastilles de sous-catégories — un champ qui contient en réalité du bourrage de mots-clés SEO hérité du legacy (ex. "a emporter toulouse, a emporter, toulouse a emporter..."), jamais pensé pour être lu par un visiteur. Retiré de l'affichage ; le champ reste utilisé tel quel pour le `<meta name="description">` (`SeoResolverService::generateDescription()`), qui en a besoin. Test : `AnnuaireSubcategoriesTest::test_category_description_is_not_displayed_on_the_page_but_still_feeds_seo_meta`.

## 53. 6 nouvelles corrections front (23/09/2026, demande client)

### 1. Bandeau : ne jamais recadrer les images

`resources/views/components/site/hero-slider.blade.php` — les visuels administrés sont des affiches ("brochures") avec du texte/des informations imprimées jusque dans les bords ; `object-cover` recadrait l'image pour remplir la boîte, coupant potentiellement ce contenu. Le conteneur était déjà pleine largeur (aucun `max-w-*` ne l'encadre dans `home.blade.php` — vérifié), donc "full width" faisait ici référence à l'affichage complet et non coupé de l'image, pas à la largeur du bloc. `object-contain` remplace `object-cover` (l'image entière est toujours visible, quitte à laisser apparaître le fond sur les côtés si le ratio ne correspond pas) ; `opacity-80` retirée sur l'image elle-même pour la même raison (ne plus l'assombrir), le dégradé existant suffit à garder la légende lisible. Test : `HomepageTest::test_hero_slider_never_crops_the_image`.

### 2. Fond des encadrés agenda teinté par catégorie

`resources/views/agenda/index.blade.php` — le fond de chaque fiche événement restait `bg-white` quelle que soit sa catégorie (seuls la bordure gauche et le badge étaient colorés, §46/§52). Même formule `color-mix()` que le badge, appliquée au fond de la carte entière (8% au lieu de 15%, la surface étant bien plus grande — le texte reste lisible quelle que soit la couleur). Un événement sans catégorie garde un fond blanc classique. Tests : `AgendaFrontRedesignTest::test_event_card_background_is_tinted_with_the_category_color` / `test_event_card_without_a_category_keeps_a_plain_white_background`.

### 3. Théâtre/Musique/Spectacles en tête du menu agenda

`EventCategory.order` existait déjà et pilotait déjà le tri (`orderBy('order')->orderBy('name')`, code inchangé) — "Agenda du jour"/Enfants/Rugby avaient déjà `order=0` (choix admin antérieur), le reste `order=1` (alphabétique). Théâtre/Musique/Spectacles passés à `order=-1` (dans cet ordre précis, celui donné par le client) pour les faire apparaître strictement avant tout le reste, y compris "Agenda du jour" — changement de DONNÉE en production uniquement, aucun code touché.

### 4. Recherche agenda élargie au lieu et à la catégorie

`EventController::renderIndex()` — la recherche libre (`?q=`) ne portait que sur `events.title` ; "escale" ne remontait donc aucun événement de la salle L'Escale si son nom n'apparaissait pas littéralement dans le titre. Élargie via `orWhereHas('area', ...)` / `orWhereHas('categories', ...)`, le tout groupé dans un `where()` imbriqué pour ne pas casser la combinaison AND avec les filtres catégorie/lieu/date déjà actifs. Tests : `AgendaFrontRedesignTest::test_search_also_matches_the_venue_name` / `test_search_also_matches_the_category_name` / `test_search_combines_with_the_active_category_filter`.

### 5. Taille de police relevée sur tout le site public

`resources/css/app.css` — `html { font-size: 112.5%; }` (18px au lieu de 16px par défaut). Toutes les classes Tailwind (`text-sm`, `text-base`...) étant en `rem`, ce changement s'applique uniformément à tout le texte du site public en un seul endroit, sans toucher chaque classe individuellement. N'affecte pas l'admin Filament, qui utilise son propre CSS compilé séparément.

### 6. Marges latérales réduites

`max-w-7xl` (1280px) élargi à `max-w-[96rem]` (1536px) sur les 8 endroits où ce conteneur se répète (header, footer, accueil, agenda, cinéma, annuaire, annonces, actualités) — laissait beaucoup d'espace inutilisé sur les grands écrans. `lg:px-8` réduit à `lg:px-6` au passage sur les mêmes conteneurs. Test : `HomepageTest::test_homepage_container_uses_the_widened_max_width`.

## 54. Teinte des encadrés agenda relevée (23/09/2026, demande client)

Retour immédiat après le §53/2 : "ce n'est pas trop distinct" — la teinte `color-mix()` ajoutée la veille (8% pour le fond de carte, 15% pour le menu catégorie et le badge) était trop diluée dans le blanc pour bien distinguer une catégorie d'une autre. Confirmé avec le client (le sens littéral de "réduire l'opacité" était ambigu — ça pouvait vouloir dire encore plus proche du blanc) : le besoin réel est moins de blanc dilué, une couleur plus prononcée. Pourcentages relevés dans `resources/views/agenda/index.blade.php` :
- Fond de carte événement : 8% → 22%.
- Menu catégorie (pastilles inactives) : 15% → 28%.
- Badge catégorie sur la fiche : 15% → 35% (relevé aussi, pour rester visiblement plus saturé que le fond de carte qui l'entoure, maintenant à 22%).

Tests `AgendaFrontRedesignTest::test_category_menu_pill_has_a_tinted_background_like_the_card_badge` / `test_event_card_background_is_tinted_with_the_category_color` mis à jour avec les nouveaux pourcentages.

## 55. 5 nouvelles corrections agenda (23/09/2026, demande client, capture jointe)

### 1. Événements du jour manquants de `/agenda`

⚠️ Bug réel trouvé et corrigé : `Event::scopeUpcoming()` (appliqué par défaut sur `/agenda` tant qu'aucun jour n'est cliqué dans le calendrier) comparait `end_date` à `now()` — un VRAI timestamp complet — alors que `end_date` vaut souvent minuit pile (`2026-09-23 00:00:00`) pour un événement scrapé/saisi sans horaire précis. Un événement se déroulant AUJOURD'HUI disparaissait donc de la liste dès la première seconde après minuit, avant même que la journée ne commence. Comparé désormais en DATE pure (`whereDate`), même convention que le filtre par jour du calendrier et que `Screening::scopeCurrentlyValid()` (bug identique déjà trouvé et corrigé côté cinéma, voir §13). Tests : `AgendaFrontRedesignTest::test_event_happening_today_remains_visible_all_day_even_late_in_the_day` / `test_multi_day_event_ending_today_remains_visible_all_day`.

⚠️ Précision utile pour la suite : la pastille "Agenda du jour" visible dans le menu catégorie n'a AUCUNE logique de date — c'est une simple `EventCategory` comme "Théâtre" ou "Rugby", alimentée manuellement (voir aussi §53/3). Le bug réel remonté par le client concernait bien le filtre par défaut de `/agenda`, pas cette pastille.

### 2. Scraper "Le Vent des Signes" — plage de dates sans année, bascule dans la mauvaise année

⚠️ Bug réel trouvé et corrigé, `ParsesFrenchDates::parseFrenchDateRange()` (partagé par Garonne/Odyssud/Interprète/Le Vent des Signes) : la date de FIN d'une plage ("19 janvier 2026 → 24 janv", exemple client) était résolue INDÉPENDAMMENT du début — sans année explicite, elle retombait sur l'heuristique "mois déjà passé → année suivante" comparée à la date du jour de LANCEMENT DU SCRAPER (`now()`), pas à la date de DÉBUT de la plage déjà résolue sans ambiguïté. Un scraper tournant en septembre voyait "janvier" comme "déjà passé" et basculait la FIN sur l'année suivante, donnant "19 janvier 2026 → 24 janvier 2027" au lieu de rester sur 2026. Fix : quand le début est résolu, sa YEAR et son MOIS servent de référence pour résoudre la fin (la bascule d'année ne s'applique plus que si le mois de fin est réellement antérieur au mois de DÉBUT — cas légitime d'un passage d'année, ex. "28 décembre → 3 janvier"). Test : `LeventDesSignesScraperTest::test_end_date_without_a_year_inherits_the_start_dates_year_not_the_scrape_run_date`.

### 3. Image par défaut avec le nom de catégorie centré

Nouveau composant `x-ui.event-thumbnail` (`resources/views/components/ui/event-thumbnail.blade.php`), utilisé sur la liste agenda ET la fiche détail (qui n'avait jusqu'ici AUCUN visuel de repli, juste rien) — remplace l'icône neutre affichée quand un événement n'a pas d'image. Fond = couleur de la catégorie (cohérent avec §46/§52/§54), repli sur la couleur de marque si aucune catégorie. Tests : `AgendaFrontRedesignTest::test_event_without_an_image_shows_the_category_name_on_a_placeholder` / `test_event_without_an_image_or_category_shows_a_generic_placeholder`.

### 4. Doublons d'agenda — 2 nouveaux critères

Investigation sur la capture client (pagination "L'Escale", 4 fiches quasi identiques) : deux mécanismes DISTINCTS de ceux déjà corrigés au §47/§52 :
- **`content:dedupe-agenda-manual-entries` élargi** : sur L'Escale, le titre scrapé a parfois ENTIÈREMENT changé de formulation (pas juste un suffixe ajouté, ex. "Un petit parad(i)s (studio)" → "Un petit parad(i)s - (Hors-les-murs)") — le critère par préfixe ne matchait plus. Mais `external_ref` (`$spectacle['s']` côté VEL) correspond alors EXACTEMENT à l'ANCIEN titre manuel — `external_ref` étant unique, ce critère est fiable SANS contrainte de jour. 19 cas supplémentaires trouvés en production. Test : `DedupeManualAgendaEntriesTest::test_manual_entry_is_deleted_when_its_title_matches_the_scraped_external_ref`.
- **Nouvelle commande `content:dedupe-duplicate-events`** (§précédent, déjà en prod) : doublons SCRAPÉS DEUX FOIS avec des `external_ref` différents pour le même événement (OpenAgenda republiant un même événement sous plusieurs slugs) — conserve la ligne au `external_ref` le plus court.

### 5. Adresse propre à chaque événement (pas celle, générique, du "Lieu")

Exemple client : "Pause du mercredi au Parc du Bois Vert" (aire "Toulouse Métropole", agenda mutualisé OpenAgenda) affichait l'adresse générique "Toulouse Métropole" au lieu du vrai lieu ("23bis Rue Pierre de Fermat, 31270 Cugnaux"), pourtant présent dans la réponse OpenAgenda (`event.location.name`/`.address`, vérifié en direct le 23/09/2026 — schéma confirmé : `{name, address, city, latitude, longitude}`). Root cause : aucune colonne pour stocker une adresse PAR ÉVÉNEMENT n'existait (`events` n'a qu'un `area_id`, et un agenda mutualisé agrège des événements à des adresses réellement différentes sous UNE seule `Area` générique). Limité à `AbstractOpenAgendaDriver` (Zenith/Metropole) — les 5 autres drivers (TheatreDeLaCite, Garonne, Escale, Ardei, GrandRond) scrapent chacun UNE salle physique fixe, leur `Area` générique est déjà la bonne adresse, rien à changer.

- Migration `2026_09_23_150000_add_venue_fields_to_events_table` : `events.venue_name`/`events.venue_address` (nullable).
- `Event::venueDisplayName()`/`venueDisplayAddress()` (accessors) : préfèrent `venue_name`/`venue_address` s'ils sont renseignés, replient sur `area->name`/`area->address` sinon (comportement historique inchangé pour les 5 drivers single-venue).
- `AbstractOpenAgendaDriver::run()` : extrait `$event['location']['name']`/`['address']`, absent silencieusement ignoré (`array_filter`, comme tous les autres champs optionnels).
- `agenda/show.blade.php` : bloc "Lieu" visible + JSON-LD `location` utilisent désormais `venue_display_name`/`venue_display_address`.

Tests : `MetropoleScraperTest::test_extracts_the_real_venue_location_from_openagenda` / `test_missing_location_does_not_break_scraping`, `PublicContentPagesTest::test_agenda_show_prefers_the_events_own_venue_address_over_the_area_one` / `test_agenda_show_falls_back_to_the_area_address_when_the_event_has_none`.

### Découverte en vérifiant en production : les doublons OpenAgenda ne sont PAS un artefact ponctuel

En nettoyant les doublons en production (les deux commandes ci-dessus, déjà déployées au §47/§52), un `content:dedupe-duplicate-events` relancé APRÈS un simple ré-scraping manuel a retrouvé **13 nouveaux groupes de doublons** créés en quelques heures — la preuve qu'OpenAgenda republie RÉELLEMENT le même événement sous un nouveau slug d'un jour sur l'autre (pas une donnée figée héritée de la migration, un phénomène CONTINU côté source). Un nettoyage ponctuel via SSH ne suffit donc pas : `App\Console\Commands\RunWebCron::handle()` (le point d'entrée réel du cron en production, voir §27 — `routes/console.php`/`Schedule::` n'est PAS utilisé en production, hébergement mutualisé sans crontab serveur) appelle désormais `content:dedupe-agenda-manual-entries` et `content:dedupe-duplicate-events` juste après `scrape:events`, à CHAQUE exécution quotidienne. Test : `WebCronTest::test_webcron_run_cleans_up_agenda_duplicates_on_every_run`.

## 56. Adresse par événement étendue à TOUS les scrapers agenda + reset complet du scraping (24/09/2026, demande client)

### 1. Le §55/5 concluait à tort que les 5 drivers "single-venue" n'avaient rien à changer

Demande client explicite : "les adresses ne doivent jamais être les adresses de Areas" — plus large que la conclusion du §55/5 (qui limitait l'extraction à `AbstractOpenAgendaDriver`). Ré-investigation EN DIRECT des 8 drivers restants (pas une supposition) — verdict différent par site, chacun vérifié contre le vrai site/API :

- **`AbstractArdeiSoftDriver` (EscaleDriver/ArdeiDriver)** : la plupart des spectacles ont bien lieu dans la salle elle-même, MAIS une minorité réelle (1/73 constaté en direct pour L'Escale) a lieu dans un lieu satellite explicitement indiqué par l'API elle-même, sous un label `"Lieu : ..."` à l'intérieur du HTML riche de `txt` (ex. "Maison de Quartier de Quéfets, 1 Boulevard Alain Savary 31170 Tournefeuille") — jamais lu jusqu'ici. Nouvelle méthode `extractVenueAddress()`, appliquée sur le texte déjà nettoyé par `cleanRichText()` (regex sur du texte structuré en blocs, plus fiable que sur le HTML brut). Test : `EscaleScraperTest::test_extracts_satellite_venue_address_from_lieu_label`.
- **`TheatreDeLaCiteDriver`** : programme dans plusieurs salles distinctes du même bâtiment ("La Salle", "Le CUB" — constaté en direct sur 5 fiches "spectacle" réelles). Récupéré depuis la ligne `.spectacle__informations__content__line` dont le texte commence par "La "/"Le " (recherche par CONTENU, pas par position : la position de cette ligne varie, et les fiches "evenement" mélangent tout sur une seule ligne au lieu de lignes séparées — dans ce cas le motif ne matche jamais en tête de ligne, aucune extraction erronée). Test : `ScrapeEventsTest::test_extracts_room_name_from_real_spectacle_detail_page`.
- **`OdyssudDriver`** : programme aussi HORS LES MURS, dans des lieux partenaires de VILLES DIFFÉRENTES — constaté en direct : "Basilique Notre-Dame de la Daurade, Toulouse" pour un spectacle réel, contre "Parc d'Odyssud, Blagnac" (l'Area) pour un autre. Le cas le plus flagrant de tous les drivers vérifiés : l'Area générique aurait affiché une VILLE FAUSSE pour cet événement. Extrait depuis `.spectacle--lieu .field--name-name` (nom du lieu) et le 1er `<p>` de `.field--name-description` (ville — le 2e `<p>` n'est qu'un lien "S'y rendre", exclu). Test : `OdyssudScraperTest::test_extracts_off_site_venue_name_and_city`.
- **`BijouDriver`** : l'API Soticket fournit un objet `location` complet par spectacle (adresse, ville, code postal) — identique sur les 44 spectacles courants (Le Bijou n'a qu'une seule salle), mais lu directement depuis l'API plutôt que supposé égal à l'Area, au cas où la programmation utiliserait un jour un lieu partenaire différent. Test : `BijouScraperTest::test_creates_event_from_real_soticket_shape` (assertions `venue_name`/`venue_address` ajoutées).
- **`GaronneDriver` / `GrandRondDriver`** : vérifié en direct sur une vraie fiche détail de chaque site — aucune mention de salle/lieu distincte de l'Area (une seule salle, pas de programmation hors les murs constatée). Rien à changer, conclusion confirmée (pas juste supposée) pour ces deux-là.
- **`LeventDesSignesDriver`** : le seul indice de "lieu" trouvé sur la fiche détail est un gabarit non résolu côté serveur (`{{lieu}}`, rendu côté client par un widget de billetterie) — aucune donnée exploitable sans exécuter le JS du site. Rien à changer.
- **`CasinoBarriereDriver` / `InterpreteDriver`** : limitations déjà documentées au §13 (front Nuxt3 sans lien de détail server-side / CMS remplacé, site actuel non scrapé du tout) — reconfirmées en direct le 24/09/2026, toujours d'actualité, hors budget de ce correctif (0 événement importé par ces 2 drivers actuellement, donc aucune régression d'adresse possible tant qu'ils restent cassés).

### 2. Reset complet des événements scrapés (doublons/incohérences de date persistants)

Demande client : "Supprime tous les scrapings des agendas (NE TOUCHE PAS CELUI DES CINÉMAS NI LES AGENDAS SAISIS MANUELLEMENT) et relance complètement le scraping". Nouvelle commande `content:reset-scraped-agenda-events` (`App\Console\Commands\Migration\ResetScrapedAgendaEvents`), portée strictement `events.source = 'scraped'` — jamais `manual`/`user_submitted`, jamais `Movie`/`Screening`/`ScreeningTime` (cinéma, table séparée).

⚠️ Suppression DÉFINITIVE (`forceDelete()`), pas un soft delete comme les autres commandes de migration de cette phase — choix explicite du client après clarification du compromis technique : `events.slug` a une contrainte UNIQUE en base, et `HasSlug` (spatie/laravel-sluggable) évite les collisions de slug même avec des lignes soft-deleted (`otherRecordExistsWithSlug()` fait un `withTrashed()`, vérifié dans le vendor) — un soft delete aurait donc forcé le nouveau `scrape:events` à générer des slugs suffixés ("-2", "-3"...) pour CHAQUE événement re-scrapé à l'identique, cassant les URLs déjà partagées/indexées pour un simple nettoyage. Le force delete libère le slug d'origine : le nouveau scraping régénère les mêmes URLs propres. Rien n'est réellement perdu : ces données sont 100% reproductibles par le scraping qui suit immédiatement. Test : `ResetScrapedAgendaEventsTest`.

Exécuté en production le 24/09/2026 : reset puis `php artisan scrape:events` (sans `--source`, les 12 sources actives). Voir le suivi d'exécution ci-dessous pour les chiffres réels.

⚠️ Non résolu / accepté tel quel : l'exemple précis donné par le client pour le bug §2 (`soudain-une-ile_creation-2`) n'a pas de ligne correspondante en base — cette page n'est plus liée depuis la page de listing actuelle de leventdessignes.fr (elle a disparu du "class" mais reste accessible en URL directe), et son texte actuel ("19 > 24 jan", SANS année du tout sur aucune des deux dates) ne peut de toute façon pas produire le décalage d'année décrit puisque `parseFrenchDateRange()` applique la MÊME référence aux deux dates dans ce cas précis (déjà le comportement avant correctif). Le bug général (une date de fin sans année réglée sur l'année suivante alors que le début a déjà une année explicite) est, lui, confirmé par relecture de code et par test de non-régression — juste pas reproductible sur CET exemple précis avec le contenu actuellement en ligne.

Exécution en production le 25/09/2026 : `content:reset-scraped-agenda-events` a supprimé définitivement 1216 événements `source=scraped`, suivi d'un `scrape:events` complet (12 sources actives). ⚠️ La connexion SSH a été interrompue ("Network error: Software caused connection abort") après les 5 premières sources (Théâtre de la Cité/Zénith/Métropole/Casino/Garonne) — relancé source par source (`--source=ID`) pour les 7 restantes, chacune déjà repeuplée entre-temps (créés=0/mis à jour=N) par le WebCron quotidien automatique (08h00 Paris, voir §27) qui s'est apparemment déclenché dans le même créneau — sans risque de doublon grâce à l'upsert par `external_ref`. État final vérifié : 789 lignes `source=scraped` en base (710 non supprimées après un nouveau passage de dédoublonnage — 11 groupes trouvés, comme prévu vu le §55, phénomène continu côté OpenAgenda), 515/789 avec `venue_address` renseigné, `manual`/`user_submitted` inchangés (18773/18). Vérifié en direct : `/agenda/je-suis-chanteur-a-lopera-recital-lyrique` affiche bien "Maison de Quartier de Quéfets, 1 Boulevard Alain Savary 31170 Tournefeuille" (JSON-LD inclus) au lieu de l'adresse générique de L'Escale.

## 57. 3 nouvelles demandes ponctuelles (25/09/2026, demande client)

### 1. Upload d'image sur la fiche annuaire payante

`ListingController::store()` accepte désormais un champ `logo` optionnel (`resources/views/annuaire/create.blade.php`, visible uniquement pour la formule payante) — même garde-fou sécurité que `ClassifiedController::store()`/`EventController::store()` : `App\Rules\GenuineImage` (inspection réelle du contenu du fichier, pas seulement l'extension déclarée) + `App\Services\Uploads\ImageSanitizer::sanitizeToTempFile()` avant stockage dans la collection média `logo` (déjà déclarée côté modèle, déjà utilisée côté admin — seul le formulaire public n'exposait pas encore ce champ). Un échec de sanitisation ne fait jamais échouer la soumission elle-même (la fiche reste enregistrée sans logo, à ajouter par l'admin lors de la modération). Tests : `PublicSubmissionNotificationsTest::test_listing_submission_with_a_genuine_logo_is_accepted` / `test_listing_submission_rejects_a_fake_image_disguised_as_a_logo`.

### 2. Tarif et référencement Google expliqués sur la fiche payante

`annuaire/create.blade.php` : la formule payante affiche maintenant "100€" dès le sélecteur de formule, et un encadré dédié dans la section "fiche complète" explique en langage simple (a) que le tarif de 100€ est réglé une fois la fiche validée par l'équipe et (b) que la fiche est ensuite soumise à Google pour un référencement rapide. Formulation volontairement engageante côté ToulouseWeb ("nous soumettons votre fiche à Google") plutôt qu'une garantie absolue sur le comportement de Google lui-même (que personne ne contrôle) — reste honnête tout en répondant à la demande "facile à comprendre pour tous les utilisateurs".

### 3. Concerts et Exposition réordonnés dans le menu agenda

Demande : insérer "Concerts" et "Exposition" entre "Spectacles" et "Agenda du jour" dans le menu catégorie de `/agenda`. Changement de DONNÉES uniquement (`event_categories.order`), pas de code — exécuté directement en production : Theatre=0, Musique=1, Spectacles=2, **Concerts=3, Exposition=4**, Agenda du jour/Enfants/Rugby=5 (inchangés entre eux), reste des catégories=6 (toutes decalées de +2 depuis l'ancien niveau 4).

## 58. Découverte majeure : ~9857 événements "manual" sont en réalité de vieilles données de scraping mal étiquetées (25/09/2026, demande client)

3 exemples concrets fournis par le client (adresse générique au lieu de l'adresse réelle, dates aberrantes en 2027, deux fiches distinctes redirigeant vers le MÊME événement source) se sont tous révélés être des lignes `events.source = 'manual'` — donc jamais concernées par `content:reset-scraped-agenda-events` (§56), qui ne cible QUE `source = 'scraped'` comme explicitement demandé le 24/09/2026 ("NE TOUCHE PAS... LES AGENDAS SAISIS MANUELLEMENT").

Investigation chiffrée sur les 18773 lignes `manual` :
- 6385 ont un slug à suffixe numérique (`...-2`, `...-3`...) — signe de collision de titre, donc de doublon probable (`HasSlug` ne suffixe que si un AUTRE enregistrement porte déjà ce slug).
- ~9857 ont une `booking_url` pointant DIRECTEMENT vers un des 12 sites activement scrapés aujourd'hui : 7929 openagenda.com, 574 ardei-soft.com, 406 grand-rond.org, 292 soticket.net (Le Bijou), 257 casinosbarriere.com, 188 leventdessignes.fr, 159 theatre-cite.com, 33 theatregaronne.com, 18 grandsinterpretes, 1 odyssud.com.

Conclusion : ces ~9857 lignes sont quasi certainement d'ANCIENNES données de scraping, migrées depuis l'ancien site — `source` valant `manual` par défaut dans le schéma migré, faute de distinction côté legacy — et non de vraies saisies manuelles par un administrateur. Elles portent les mêmes bugs que l'ancien scraper (adresse générique, dates mal calculées) sans jamais bénéficier des correctifs apportés au scraper ACTUEL (§55/§56), puisqu'elles ne sont jamais retouchées par lui.

Exemple concret vérifié (`slug=soudain-une-ile-creation` / `soudain-une-ile-creation-2`) : 2 lignes `source=manual`, `external_ref=NULL`, `created_at=2026-09-06` (date de la migration initiale) — l'une avec `booking_url=.../soudain-une-ile_creation/`, l'autre `.../soudain-une-ile_creation-2/` (le site source a changé l'URL de la fiche depuis, l'ancienne redirige désormais vers la nouvelle) — 2 fiches distinctes sur ToulouseWeb pour un seul et même spectacle réel, chacune avec une plage de dates différente et fausse.

Décision client (options présentées : supprimer+re-scraper / dédupliquer seulement / échantillon plus large avant décision) : **supprimer et re-scraper**, comme pour le §56.

Nouvelle commande `content:reset-legacy-manual-scraped-events` (`App\Console\Commands\Migration\ResetLegacyManualScrapedEvents`) — portée stricte : `source = 'manual'` ET `booking_url LIKE '%domaine%'` pour un des 10 domaines listés ci-dessus. Ne touche JAMAIS un `manual` sans booking_url reconnu (vraie saisie manuelle probable), ni `scraped`/`user_submitted`, ni le cinéma. Suppression DÉFINITIVE, même raisonnement qu'au §56 (contrainte unique sur `slug`, éviter les suffixes "-2" parasites au re-scraping). Test : `ResetLegacyManualScrapedEventsTest`.

Exécuté en production le 25/09/2026 : 9697 lignes supprimées définitivement, `scrape:events` relancé source par source (12 sources, même précaution qu'au §56 après une nouvelle coupure réseau ponctuelle sur la première tentative globale), puis les 2 commandes de dédoublonnage (11 doublons trouvés et supprimés, comme au §56 — phénomène continu côté OpenAgenda). Vérifié en direct :
- `/agenda/exposition-air-france-une-histoire-delegance-1` (recréé frais, `source=scraped`) affiche désormais "L'Envol des Pionniers — 6 Rue Jacqueline Auriol, 31400 Toulouse" (JSON-LD inclus) au lieu de l'adresse générique "Toulouse Métropole".
- "Soudain, une île" n'existe plus qu'en UNE seule fiche (`soudain-une-ile-1`, `source=scraped`, external_ref réel `joan-cambon_anne-lefevre_soudain-une-ile` — le titre affiché côté source a changé depuis la migration initiale) au lieu des 2 doublons legacy à dates incohérentes. Le texte source ("18 > 20 jan", toujours sans année) est maintenant résolu de façon AUTO-COHÉRENTE (18 janvier 2027 → 20 janvier 2027, les deux bornes sur la même année) grâce au correctif du §55/2 — confirme que le bug initialement signalé par le client tenait aux données legacy stagnantes, pas au scraper actuel.

État final : `manual`=8914 (contre 18773 avant, 9697 supprimées comme prévu par le dry-run), `scraped`=710, `user_submitted`=16 non supprimés sur 18 au total (2 déjà soft-deleted depuis le 18/09 et le 24/09, avant cette commande — sans rapport avec elle, confirmé par leur `deleted_at`).

## 59. TheatreDeLaCiteDriver : dates réelles depuis la fiche détail, réservation conditionnelle (28/09/2026, demande client)

Le client a lui-même repéré et décrit précisément la structure DOM réelle du site (avant même que je ne la vérifie en direct) — instructions suivies puis affinées après vérification live sur 8+ fiches :

1. **Lien de détail** : le client mentionnait une classe `.is-internal` — vérifiée en direct, elle n'existe PAS sur les cartes de listing (seulement sur un lien du footer, "S'inscrire à la newsletter", sans rapport). L'extraction déjà en place (premier `<a>` de la carte) reste donc inchangée, elle produit déjà le bon résultat.
2. **Date** : venait jusqu'ici de la carte de LISTING (`.programmation-grid__item__date`, qui n'a jamais qu'UNE SEULE date, jamais de plage) — remplacée par la fiche détail (`.spectacle__period`), seule à afficher la vraie plage. 3 formats réels vérifiés en direct :
   - Une seule date : `"8 octobre 2026"`.
   - Plage même mois : `"7 – 8 octobre 2026"` — le DÉBUT n'a NI mois NI année dans le DOM (juste "7"), empruntés à la fin avant reparsing.
   - Plage entre mois différents : `"23 septembre – 3 octobre 2026"` — le DÉBUT a un mois mais pas d'année, empruntée à la fin (sinon elle retomberait sur l'année du scraper).

   Piège DOM réel (le client l'avait anticipé : *"certains formats de date peuvent avoir plusieurs espaces ou saut de ligne"*) : le séparateur est un tiret CADRATIN "–" (U+2013), pas un tiret simple (les deux acceptés par prudence) ; les espaces entre jour/mois/année sont des espaces INSÉCABLES U+00A0 (`&nbsp;`), pas des espaces ASCII — `\s` de PCRE ne les reconnaît pas nativement, converties explicitement (`str_replace("\u{00A0}", ' ', ...)`) avant tout parsing, sans quoi la regex de date échouait silencieusement.

   `end_date` reflète désormais la VRAIE date de fin (auparavant toujours forcée égale à `start_date`, la plage n'était jamais capturée).
3. **Réservation** : ne fixe `booking_url` QUE si le bloc `.is-billeterie` existe sur la fiche détail (repli explicite sur AUCUN lien sinon) — remplace la recherche par texte "Réserver" (fragile face à un changement de libellé). Vérifié en direct : les "evenements" gratuits (bord-de-scène, visite du théâtre...) n'ont réellement AUCUNE billetterie, la classe est simplement absente.

`TheatreDeLaCiteDriver::fetchDetail()` fait maintenant une SEULE requête HTTP par carte (avant : la date venait de la carte de listing en amont, `fetchDetail()` n'apportait que prix/réservation/lieu en aval — désormais tout vient de la fiche détail en un seul passage). Tests : `ScrapeEventsTest::test_single_date_period_sets_the_same_start_and_end_date` / `test_same_month_range_borrows_month_and_year_for_the_start_date` / `test_cross_month_range_borrows_only_the_year_for_the_start_date` / `test_no_billeterie_block_means_no_booking_url`.

## 60. EscaleDriver migré vers le vrai site vitrine lescale-tournefeuille.fr (30/09/2026, demande client)

Remplace l'ancienne source (API JSON de la plateforme de billetterie Ardei-Soft/VEL, `AbstractArdeiSoftDriver`) par le site vitrine officiel de la salle — bien plus riche par événement (adresse réelle, prix détaillé par tarif, description, quasi tous absents ou peu exploitables côté API VEL). `ArdeiDriver` (L'Aria, Cornebarrieu) N'EST PAS concerné, reste sur l'API VEL.

Le client a fourni des pistes précises (`.spectacle-item`, position des dates/de la description) en prévenant lui-même qu'il ne s'agissait que de pistes ("je te laisse analyser et améliorer selon le DOM en standard"). Vérifié en direct le 30/09/2026, plusieurs divergences réelles trouvées :

- **`.spectacle-item` n'existe PAS côté serveur** : la liste de `/spectacles/` est chargée en JavaScript (calendrier filtrable), 0 occurrence dans le HTML brut. Le site expose en revanche une VRAIE API REST WordPress standard pour son custom post type (`/wp-json/wp/v2/les_spectacles`, 242 entrées) — bien plus fiable que parser un listing Elementor pour title/slug/link/image (résolue via `_embed`). Filtré sur la taxonomie `etat_du_spectacle` pour exclure les spectacles de "Saisons précédentes"/"Archives des rencontres et ateliers" (~164/242 entrées, ne laisse que les ~78 spectacles de la saison en cours).
- **Les indices "3ème et 4ème h2" ne correspondent pas à la réalité** : un bandeau d'annonce SITE-WIDE (`<header class="elementor-location-header">`) utilise la MÊME classe CSS que les dates et décale tous les index — cause probable de l'incertitude du client lui-même. Corrigé en scopant à `.elementor-location-single` (le vrai corps de la fiche) : les dates y sont alors systématiquement les 1 ou 2 PREMIERS `h2.elementor-heading-title.elementor-size-default`, suivis d'un `h2` "Galerie" qui sert de borne de fin stable. Même bug de propagation d'année que rencontré au §59 (TheatreDeLaCiteDriver) quand la plage n'a pas d'année sur son premier terme ("30 septembre" → "4 octobre 2026") : corrigé de la même façon (emprunt direct du texte, pas de comparaison de mois qui donnait +1 an à tort).
- **Description** ("aucune distinction ni classe css distincte", confirmé par le client) : identifiée par un indicateur plus fiable que la position — parmi les blocs de premier niveau avant "Galerie", en excluant le fil d'Ariane, le bloc date/lieu (contient "Lieu") et le bloc tarifs (contient "Tarif"), c'est le bloc restant avec le PLUS de texte. Vérifié sur 2 fiches réelles très différentes (synopsis classique de 1324 caractères sur l'une, encart d'annulation de 992 caractères sur l'autre — les deux fois le bloc le plus long est le bon, y compris face à un décoy substantiel "Le site de la compagnie... Auteur:... Distribution:...").
- **"Lieu :"** est un `<p>` à PART ENTIÈRE (texte "Lieu : " seul) — la vraie valeur ("l'Escale", "Cinéma Utopia"...) est dans le `.elementor-widget-text-editor` SUIVANT (élément frère), jamais dans le même nœud.
- **Horaire** ("Du mardi au samedi 20H30 – Dimanche 16H00", "19h"...) : le premier texte libre trouvé DANS LE MÊME bloc que les dates (remonté par ancêtre depuis le `h2` de date, pas depuis toute la fiche — sans ce scope, le premier texte libre de toute la page était par erreur le sous-titre "Cie Grenier de Toulouse", plus haut dans le document).
- **Réservation** : le sélecteur du client matche 4 boutons différents par fiche — filtré sur le TEXTE "Billetterie" (stable) plutôt que la position. Pointe vers... ardei-soft.com : confirme que ce nouveau site vitrine est un habillage au-dessus de la MÊME plateforme de billetterie que l'ancienne source.
- **Catégorie** : résolue depuis la taxonomie `type_de_spectacle` (Théâtre/Concert/Danse/Cirque/Festival...) par correspondance de libellé, en excluant "Spectacle" (fourre-tout appliqué à 167/242 entrées, sans valeur de catégorisation).

Tests : `EscaleScraperTest` (réécrit intégralement, fixtures fidèles à la structure Elementor réelle vérifiée en direct).

⚠️ Bug réel trouvé et corrigé en déployant : `per_page=100&_embed=1` (résolution du featured_media en un seul appel) met ~48s à répondre côté API réelle — au-dessus du timeout HTTP partagé (20s, `FetchesHttp`), faisait échouer toute la source. Sans `_embed`, la même requête répond en <1s. Images désormais résolues séparément via l'endpoint standard `/media` (batché par `include[]`, <1s pour ~78 ids) — `EscaleDriver::fetchFeaturedImages()`.

Exécuté en production le 30/09/2026 : les 70 anciens événements scrapés (ancien schéma Ardei-Soft/VEL) supprimés définitivement (même raisonnement qu'aux §56/§58 : force delete pour libérer les slugs), puis `scrape:events --source=33` a importé 78/78 spectacles frais sans erreur. Vérifié en direct sur `/agenda/colline-1` : description complète, plage de dates (30 septembre → 4 octobre 2026), adresse réelle ("l'Escale — Place Roger Panouse 31170 Tournefeuille"), tarifs détaillés, JSON-LD cohérent. `content:dedupe-duplicate-events`/`content:dedupe-agenda-manual-entries` : 0 doublon.

## 61. Le bouton "Agenda du jour" n'affichait toujours rien (30/09/2026, demande client)

⚠️ Bug réel trouvé et corrigé : "Agenda du jour" est une `EventCategory` comme "Théâtre" ou "Rugby", alimentée manuellement — déjà documenté au §55/1 ("la pastille... n'a AUCUNE logique de date"). Vérifié en direct : **0 événement** n'a jamais été rattaché à cette catégorie en production, pour une raison structurelle et non un oubli ponctuel — personne ne peut "taguer" à l'avance un événement comme étant "celui d'aujourd'hui", la date change tous les jours. Le bouton était donc condamné à rester vide par construction depuis le début, le nom de la catégorie ("Agenda du JOUR") indiquant pourtant sans ambiguïté un filtre par DATE, pas une catégorie de contenu.

Corrigé dans `EventController::renderIndex()` : cas spécial sur le slug `agenda-du-jour` — ignore le rattachement catégorie (qui ne matchera jamais rien) et applique le même filtre que `?date=` avec la date du jour (par défaut ; la navigation Veille/Lendemain de la vue reste fonctionnelle par-dessus). Le widget calendrier (comptage par jour) ignore aussi le filtre catégorie dans ce cas, pour ne pas se retrouver vide lui aussi. Test : `AgendaFrontRedesignTest::test_agenda_du_jour_button_shows_todays_events_regardless_of_category_tagging` (événement SANS aucune catégorie rattachée, exactement le cas réel).

## 62. Pastille "à valider" généralisée à Fiches/Événements/Actualités (30/09/2026, demande client)

Demande, capture jointe montrant la pastille "3" sur "Avis films" dans le menu admin : même traitement pour Fiches annuaire, Événements agenda, Actualités, Annonces. `ClassifiedResource::getNavigationBadge()` existait déjà (même motif que `MovieCommentResource`, tous deux `where('status', 'pending')->count() ?: null`) — étendu à `EventResource`/`ListingResource`/`NewsResource`, qui ne l'avaient pas. Les 3 partagent le même statut `pending` forcé côté `store()` public (voir docblocks respectifs), donc le même filtre s'applique tel quel. Tests : `AdminNavigationBadgesTest` (les 4 ressources, y compris Classified pour mémoire — déjà en place avant cette demande).

## 63. Upload d'image sur la proposition d'actualité (01/10/2026, demande client)

`NewsController::store()` (`/actualites/proposer`) accepte désormais un champ `image` optionnel — même garde-fou sécurité que les autres dépôts publics (`App\Rules\GenuineImage` + `App\Services\Uploads\ImageSanitizer::sanitizeAndStore()`, le même chemin que `EventController::store()` : `News` utilise une simple colonne `image` comme `Event`, pas une collection Spatie Media Library comme `Listing`/`Classified`). Un échec de sanitisation ne fait jamais échouer la soumission (l'article reste enregistré sans image, à ajouter par l'admin lors de la modération). Tests : `PublicSubmissionNotificationsTest::test_news_submission_with_a_genuine_image_is_stored_and_sanitized` / `test_news_submission_rejects_a_fake_image_disguised_as_a_photo`.

⚠️ Bug réel trouvé et corrigé au passage (test devenu rouge en exécutant la suite complète, sans rapport avec cette demande) : `GrandRondDriver::extractDateRangeFromText()`, repli générique pour les dates au format libre ("Mercredi 30 septembre et samedi 3 octobre 2026") — chaque jeton de date était parsé INDÉPENDAMMENT ; seul le dernier portait une année explicite, les autres retombaient sur l'heuristique "mois déjà passé par rapport au mois du SCRAPEUR -> année suivante" (même famille de bug qu'aux §55/2, §59, §60). "30 septembre" scrapé en octobre basculait à tort sur 2027. Corrigé en repérant l'année explicite du groupe de jetons et en la complétant en texte sur ceux qui n'en ont pas, avant parsing — jamais de comparaison de mois ambiguë, même technique que les correctifs précédents.

## 64. Image de marque ToulouseWeb par défaut sur tous les encadrés sans image (01/10/2026, demande client)

Fichier fourni (`image_default.png`, à la racine du dépôt) déplacé vers `public/branding/default-card-image.png` (même convention que `toulouseweb-icon.png`/`toulouseweb-logo.png`, déjà utilisés pour le favicon/l'og:image de secours).

Nouveau composant partagé `x-ui.entity-image` (`resources/views/components/ui/entity-image.blade.php`) : affiche l'image réelle si elle existe, sinon un repli centré sur l'image de marque. ⚠️ Piège anticipé par le client lui-même ("la largeur ne doit pas se tronquer pour ne pas couper le texte toulouseweb.com") : le repli utilise `object-contain` (jamais `object-cover`) sur fond `bg-brand-900` (assorti au rouge sombre des coins de l'image, échantillonné en direct : `#5b0101`–`#c30203`) — l'image de marque est CARRÉE, les encadrés ne le sont pas tous (4/3 pour l'annuaire/annonces/actualités, 2/3 pour les affiches de films, 16/9→21/9 pour la fiche annuaire) : `object-cover` aurait rogné le bas de l'image (et donc le texte) dans un conteneur plus large que haut, `object-contain` garantit l'image entière toujours visible quel que soit le ratio.

Appliqué à la place de l'icône neutre/du vide précédent sur : `x-ui.card` (composant partagé listing/annonces/actualités/accueil), la grille de films (`cinema/index.blade.php`, `home.blade.php`), la fiche film (`cinema/movie.blade.php`), la vignette film par séance (`cinema/salle.blade.php`), la bannière de fiche annuaire (`annuaire/show.blade.php` — y compris les fiches **gratuites**, qui n'ont jamais de logo par conception, brief §5), la galerie d'annonce sans photo (`annonces/show.blade.php`) et l'image de tête d'actualité (`actualites/show.blade.php`). L'agenda (`x-ui.event-thumbnail`) n'est PAS concerné — son repli existant (nom de la catégorie centré sur un fond coloré, §55/3) est plus informatif et a été explicitement demandé il y a une semaine, conservé tel quel.

Décision client (question posée, 2 approches possibles) : traitement **front uniquement**, pas de backfill en base — les colonnes `image`/collections média restent honnêtes (une fiche sans vraie photo reste identifiable comme telle en admin), et une vraie image ajoutée plus tard reste prioritaire sans rien à changer. Tests : `DefaultEntityImageTest` (listing gratuit, annonce, actualité, film, + un cas "vraie image" pour vérifier qu'elle reste prioritaire).

## 65. Lien "site web" cassé sur les fiches annuaire/actualités sans schéma (02/10/2026, demande client)

⚠️ Bug réel trouvé et corrigé, exemple client : `https://toulouseweb.com/annuaire/fiche/www.coursdedansetoulouse.fr` — le lien "Visiter le site" pointait vers `toulouseweb.com/annuaire/fiche/www.coursdedansetoulouse.fr` au lieu du vrai site externe. Cause : `website` (legacy, confirmé en base) est parfois stocké SANS schéma ("www.exemple.fr") — un `<a href="www.exemple.fr">` est alors interprété par le navigateur comme un chemin RELATIF à la page courante, pas une URL externe. N'arrive jamais pour une fiche saisie via le formulaire public (`'website' => ['nullable', 'url', ...]` exige déjà un schéma), seulement sur les ~2978 fiches migrées depuis `t_article`/`t_news`.

Nouveau `LegacyCleaner::normalizeUrl()` : préfixe `https://` si aucun schéma n'est présent (`://` absent, et pas déjà `mailto:`/`tel:`), laisse inchangé sinon. Appliqué via de nouveaux accesseurs, même principe que `Listing::cleanPhone()` (colonne stockée JAMAIS modifiée, seul l'affichage est nettoyé) :
- `Listing::cleanWebsite()` / `cleanReservationUrl()` — fiche annuaire (lien "Visiter le site", bouton "Réserver", JSON-LD `url`).
- `News::cleanWebsite()` — actualité (bloc "informations pratiques").

`Event::booking_url`/`Classified` : non concernés — toujours construits par le code (scrapers) ou validés avec le schéma déjà exigé (formulaires publics), jamais de données legacy sans schéma pour ces champs-là. Tests : `LegacyCleanerTest::test_normalize_url_*`, `ListingCleanWebsiteTest`, `PublicContentPagesTest::test_annuaire_show_adds_https_to_a_website_without_a_scheme`, `NewsResourceEventFieldsTest::test_news_show_adds_https_to_a_website_without_a_scheme`.

## 66. Audit HTML résiduel sur tous les champs texte brut de toutes les entités (02/10/2026, demande client)

Demande explicite : "Verifie pour toutes les encodage HTML de toutes les entités... en front, c'est pas propre de voir des balises HTML" — exemple donné, fiche annuaire "Un ingénieur à la maison" : `address` = `"<b>Un ingénieur à la maison</b><br>6 Avenue de la Gloire - Toulouse"`, affiché tel quel via `{{ }}` (échappement Blade), les balises apparaissant donc LITTÉRALEMENT en texte visible côté public.

Audit chiffré en base sur tous les champs texte brut (pas les champs riches type `description`/`body`, déjà traités à part, voir plus bas) de tous les modèles publics (Listing, Area, News, Event, Classified) :
- **`listings.address`** : 659/2978 fiches (legacy stocke le nom de l'enseigne en gras suivi d'un saut de ligne avant la vraie adresse — exactement l'exemple du client).
- **`areas.address`** : 24 lignes (adresse multi-lignes avec `<br>`) — publiquement visible via `Event::venueDisplayAddress()` (repli sur l'Area quand l'événement n'a pas sa propre adresse, voir §55/5).
- **`listings.phone`** : 1 cas (sur les 127 déjà couverts par `cleanPhone()`, §24) où une balise `<b>` imbriquée autour du marqueur "Email" laissait une balise orpheline en fin de chaîne.
- **`news.title`** : 5 lignes sur plusieurs milliers.
- Tout le reste (listings.city/short_description/email, areas.phone — non affiché publiquement —, events.title/price/description, classifieds.title/location/description, news.address/phone/price/excerpt) : AUCUNE contamination réelle — les quelques faux positifs trouvés (`events.title`/`news.title`/`events.price` contenant un "<" littéral type "13<17 decembre"/"gratuit <12 ans") sont des séparateurs/comparaisons décoratifs, PAS des balises HTML.

⚠️ Piège réel découvert en construisant le correctif : `strip_tags()` seul dévore tout le texte entre un "<" isolé (sans balise valide) et le PROCHAIN ">" rencontré dans le reste de la chaîne — ou jusqu'à la fin s'il n'y en a aucun (comportement PHP documenté, pas spécifique à ce projet). Appliqué naïvement aux cas ci-dessus ("13<17 decembre"), il aurait tronqué le texte au lieu de le nettoyer (`strip_tags("Marin... 13<17 decembre")` donne réellement `"Marin... 13"`, vérifié en direct). `LegacyCleaner::stripHtml()` (nouvelle méthode) ne retire donc que des balises bien formées (`</?[a-zA-Z][a-zA-Z0-9]*(?:\s+[^<>]*)?>`, une lettre immédiatement après `<`/`</`), remplacées par une espace (jamais une balise/un "<" isolé) ; décode aussi les entités HTML résiduelles.

Deux traitements distincts selon le nombre de points d'affichage (principe déjà établi avec `cleanPhone()`/`cleanWebsite()` — colonne stockée JAMAIS modifiée, seul l'affichage est nettoyé) :
- **Accesseur d'affichage** (`address`, peu de points d'affichage) : `Listing::cleanAddress()` / `Area::cleanAddress()` (ce dernier utilisé par `Event::venueDisplayAddress()`, un seul point de lecture).
- **Correction ponctuelle en base** (`news.title`, des dizaines de points d'affichage — h1, balise `<title>`, JSON-LD, fil d'Ariane, cartes apparentées... menacer un accesseur à travers TOUS serait fragile) : nouvelle commande `content:strip-html-from-news-titles`, mise à jour en SQL BRUT (`DB::table('news')->update()`, pas `News::update()`) pour ne jamais déclencher la régénération automatique du `slug` par `spatie/laravel-sluggable` (qui aurait changé l'URL déjà indexée de ces articles — `News::getSlugOptions()` ne désactive pas la régénération sur update).

Tests : `StripHtmlTest` (dont les 2 pièges "<" littéral), `ListingCleanAddressTest`, `ListingCleanPhoneTest` (nouveau cas balises imbriquées), `PublicContentPagesTest::test_annuaire_show_strips_html_from_a_legacy_address` / `test_agenda_show_strips_html_from_the_area_address_fallback`, `StripHtmlFromNewsTitlesTest` (dont la non-régression sur le "<" littéral et la préservation du slug).

⚠️ Second piège réel trouvé en dry-run AVANT exécution en production (jamais sur le dépôt, donc jamais testé par la suite initiale) : comparer seulement `stripHtml($title) !== $title` capte AUSSI de simples espaces multiples ("mot  mot" -> "mot mot", un problème différent, bien plus répandu) — 291 titres auraient été modifiés à tort, contre 5 avec une VRAIE balise. Corrigé en ajoutant `LegacyCleaner::containsHtmlTag()` (même regex que `stripHtml()`, extraite en constante partagée `HTML_TAG_PATTERN`) comme filtre préalable dans la commande — seules les lignes contenant une balise bien formée sont même candidates à la correction. Test : `StripHtmlFromNewsTitlesTest::test_does_not_touch_a_title_with_only_multiple_spaces_and_no_real_tag`.

À exécuter en production après déploiement : `content:strip-html-from-news-titles` (5 titres à vraie balise identifiés en dry-run, 291 faux positifs désormais exclus).

## 67. Rapport Google Search Console : champs Event manquants/invalides (02/10/2026, demande client)

Rapport GSC fourni par le client sur le rich result "Event" (`agenda/show.blade.php`, seule page du site à émettre ce type de JSON-LD) : `performer` manquant (~63), `organizer` manquant (~63), `offers` manquant (~62), `image` manquant (2), et dans `offers` : `availability`/`validFrom`/`url` manquants (1 chacun), format de `price` invalide (1). (`address` dans `location` et `eventStatus` : "Sans objet", déjà corrects.)

- **`offers` manquant sur ~62/65 événements** : cause directe — `'offers' => $event->price ? [...] : null`, omis dès que `price` était vide (la majorité des événements, qui n'ont simplement pas de tarif connu). Désormais TOUJOURS présent (Google l'exige pour afficher le rich result Event), `url` repliant sur la page de l'événement elle-même (`$event->publicUrl()`) si aucun lien de billetterie connu — un `Offer` doit obligatoirement avoir une `url`.
- **Format de `price` invalide** : `price` est un champ texte libre ("de 8 € à 15 €", "Tarif plein : 22 € | Tarif réduit : ..."), jamais un simple nombre comme l'exige schema.org. Nouvel accesseur `Event::structuredDataPrice()` : extrait le premier montant suivi de "€" (le tarif le plus bas pour une fourchette, cohérent avec un prix "à partir de"), replie sur "0" si rien de fiable ne se dégage — jamais une valeur inventée, jamais le texte brut.
- **`performer`/`organizer` manquants sur ~63/65** : aucun champ dédié dans le modèle (pas d'artiste/compagnie distinct du titre côté scraping, voir TECHNICAL_DOCUMENTATION.md §13 et suivants) — repli honnête sur le LIEU réel de l'événement (`venue_display_name`), qui organise/accueille bien la représentation, plutôt que d'inventer une donnée absente. Type `Organization` (accepté par schema.org pour ces deux champs, pas réservé aux `Person`).
- **`image` manquant sur 2 événements** : replie désormais sur l'image de marque ToulouseWeb (`public/branding/default-card-image.png`, déjà utilisée comme repli visuel sur tout le site, voir §64) au lieu de laisser le champ absent.
- **`availability`/`validFrom`** : désormais toujours renseignés (`https://schema.org/InStock`, `$event->created_at` — date à laquelle l'offre est devenue visible sur le site, en l'absence d'une vraie date de mise en vente côté source).

⚠️ Bug de scraping découvert EN CONSTRUISANT ce correctif, root cause d'une partie des prix invalides : `TheatreDeLaCiteDriver` prenait TOUJOURS la 1ère ligne `.spectacle__informations__content__line` comme "prix" — or sur une fiche "spectacle" (la majorité), cette ligne est en réalité le bandeau de DISCIPLINE ("Cirque Musique Théâtre"), jamais un tarif, confirmé en direct sur plusieurs fiches réelles. Corrigé : ne retenue comme prix que si elle contient un vrai indice tarifaire ("€"/"gratuit"/"libre").

Tests : `EventStructuredDataPriceTest`, `tests/Feature/ScrapeEventsTest.php::test_discipline_banner_is_never_stored_as_the_price` / `test_a_real_price_line_is_still_captured`, `PublicContentPagesTest::test_agenda_show_json_ld_always_includes_offers_performer_and_organizer` / `test_agenda_show_json_ld_price_is_a_valid_number_not_the_raw_free_text`.

### Demande indexation GSC automatique à chaque validation d'entité

Déjà entièrement construit et testé (voir TECHNICAL_DOCUMENTATION.md §20, `App\Services\Seo\GoogleIndexingService` + `App\Observers\GoogleIndexingObserver`, enregistré globalement dans `AppServiceProvider::boot()`) : **tous** les modèles concernés (`Listing`, `News`, `Classified`, `Event`) implémentent déjà `HasGoogleIndexingUrl` — une demande d'indexation (`URL_UPDATED`) part automatiquement vers l'API Google Indexing à CHAQUE fois qu'une fiche passe en `published` (donc à chaque validation admin), sans action supplémentaire requise côté code.

⚠️ Vérifié en production le 02/10/2026 : **désactivé** (`GOOGLE_INDEXING_ENABLED=false`, `GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64` vide) — il manque uniquement les identifiants réels. Recherche exhaustive dans `/old/` (legacy) : AUCUNE clé de compte de service Google (`private_key`/`client_email`) ni mention d'API d'indexation nulle part — seuls 2 fichiers de vérification de propriété Search Console (`google*.html`, pour la vérification de domaine, pas pour l'API). Le legacy n'a donc probablement jamais eu d'indexation automatisée, juste le bouton manuel "Demander une indexation" de l'interface Search Console. Mise en place des vraies clés = tâche cliente (nécessite son propre accès Google Cloud/Search Console), voir le message de réponse pour la procédure exacte.

**Activé en production le 05/10/2026** : client a créé un compte de service Google Cloud (`toulouseweb-indexing@toulouseweb-509305.iam.gserviceaccount.com`), activé l'API Indexing sur le projet `toulouseweb-509305`, et ajouté ce compte comme "Propriétaire" sur la propriété Search Console de toulouseweb.com (seul rôle qui autorise l'API Indexing à publier, un rôle moindre est refusé par Google). Clé JSON générée côté client, encodée en base64 et déposée dans le `.env` de production (`GOOGLE_INDEXING_ENABLED=true`, `GOOGLE_INDEXING_CREDENTIALS_JSON_BASE64=...`), jamais commitée au dépôt. Vérifié en conditions réelles juste après : un `queue()`/`flush()` déclenché manuellement sur une fiche annuaire publiée a bien obtenu un jeton OAuth2 valide (mis en cache, donc authentification JWT RS256 réussie) et incrémenté le compteur de quota journalier, sans aucune ligne d'erreur dans `storage/logs/laravel.log` — confirme que le flux `GoogleIndexingObserver` → `GoogleIndexingService::flush()` fonctionne de bout en bout avec les vraies clés, sans modification de code nécessaire (l'intégration était déjà entièrement construite, voir ci-dessus).

### Exécution en production (02/10/2026)

- `TheatreDeLaCiteDriver` re-scrapé (source #26, 65 fiches) : le correctif de code n'écrase jamais un champ à `null` (`array_filter` sur le payload `updateOrCreate`, convention établie pour ne pas régresser un champ déjà bon lors d'un re-scrape partiel) — les ~35 `price` déjà contaminés par un ancien scrape (bandeau de discipline) ne se sont donc PAS auto-corrigés au simple re-scrape. Nettoyage ponctuel direct en base (`UPDATE ... SET price=NULL WHERE price NOT LIKE '%€%' AND NOT LIKE '%ratuit%' AND NOT LIKE '%libre%'`, scopé à cette seule Area et `source='scraped'`) : 30 lignes corrigées, 5 faux positifs vérifiés et laissés intacts (mentions légitimes de "Théâtre"/"Musique" dans un vrai texte de tarif Odyssud, ex. "Tarifs spéciaux (Théâtre Garonne) (de 10€ à 25€)").
- Vérifié en direct : `/agenda/camera-obscura-1` (prix réel "de 8 € à 16 €") → `offers.price="16"` ; `/agenda/qui-som` (sans prix connu) → `offers.price="0"`, `performer.name`/`organizer.name` = le lieu réel ("La Salle").

## 68. Retour en arrière UI/UX cinéma (05/10/2026, retours clients réels)

Le client a transmis 2 retours d'utilisateurs réels sur la partie cinéma de la refonte (captures jointes de `preprod.toulouseweb.com`, illustrant l'ancienne version du site) :
> "je recherchais le programme d'un cinéma précis, j'avais accès à une grille jour par jour et non une liste de film qui ne sont pas placés en ordre chronologique. [...] l'entrée par salle est plus pertinente que l'entrée par film car d'un seul coup d'oeil on peut se déterminer."
> "Apparemment vous avez modifié la présentation des programmes de cinéma ? Pas une réussite, rien ne vaut un bon vieux tableau comme ceux utilisés auparavant !"

Deux pages concernées :

**`/cinema` (index)** — l'entrée "par salle" (2 colonnes "Toulouse et complexes"/"Toiles de banlieues", nom + adresse) redevient le contenu principal, juste après la recherche, plutôt qu'une simple rangée de puces sous la grille de films. La grille de films/"Les plus commentés"/"Panorama" (toutes des demandes clientes plus récentes, §49) sont conservés plus bas — ni supprimés ni régressés, juste redescendus (maillage interne SEO vers les fiches films, aucune raison de le retirer, le client n'a pas demandé sa suppression).

Nécessite une vraie donnée métier absente de la v1 : la distinction "complexe"/"banlieue" existait dans le legacy (`t_cine.id_cine_categ`, 1|2) mais n'avait jamais été migrée (la v1 n'affichait les salles que comme des puces non catégorisées). **Pas une donnée dérivable de l'adresse/code postal** (vérifié ligne à ligne : CGR Blagnac/Gaumont Labège/Kinepolis Fenouillet sont "complexe" bien qu'hors Toulouse-ville, alors que Tempo Ciné/Le Castelia — en pleine périphérie comme les précédents — sont "banlieue" ; la vraie distinction legacy est grande chaîne/circuit vs petite salle associative, pas la géographie). Nouvelle colonne `cinemas.zone` (`complexe`|`banlieue`, défaut `complexe`), backfillée dans la migration elle-même depuis le mapping `legacy_id` => catégorie lu dans `old/toulouse.sql` (`database/migrations/2026_10_05_120000_add_zone_to_cinemas_table.php`), vérifiée contre les 28 salles réelles de production (correspondance exacte avec les 2 colonnes de la capture client, y compris les 2 salles renommées depuis le legacy — "Gaumont Wilson" => "Pathé - Gaumont Wilson", "Le Central" => "Grand-Central Colomiers" — et la seule salle sans `legacy_id` correspondant au dump, "UGC Montaudran", classée "complexe" par défaut comme la chaîne UGC dont elle fait partie). Éditable depuis `CinemaResource` (Filament) pour toute salle future.

**`/cinema/salles/{slug}`** — remplace la liste à plat de blocs par film (horaires en `flex-wrap`, ordre d'insertion donc pas chronologique) par un vrai tableau grille "1 film par ligne x 7 colonnes" (mercredi à mardi, dates réelles en en-tête, même semaine cinéma que le bloc "Panorama" de l'index — logique désormais partagée via `CinemaController::cinemaWeekDays()`). Chaque ligne : miniature volontairement PETITE (`w-12`, pas le grand format `w-32` du 14/09/2026 — demande explicite : "ne pas mettre la hauteur de chaque ligne trop haute [...] garde la hauteur comme dans la capture avec juste une miniature d'image"), titre, et une ligne de métadonnées compacte (genres · durée · réalisateur · distributeur, même convention `implode(' · ')` que `cinema/movie.blade.php` — plus léger que les 4 lignes labellisées séparées de l'ancienne version, sans perdre d'information). Les horaires de chaque colonne-jour sont regroupés par `ScreeningTime::weekday` (0-6, un gabarit hebdomadaire récurrent, PAS une date — voir §10) — indépendant des dates affichées en en-tête, qui ne servent qu'à l'affichage ; `<x-cinema.screening-time>` reste inchangé (label jour + heure, lien de réservation désactivé si expiré), réutilisé tel quel dans chaque cellule pour ne RIEN régresser sur `CinemaPastScreeningLinksTest`/le test de convention de jour.

Aucune navigation "semaine précédente/suivante" (contrairement à l'ancienne version) : hors scope du retour client (qui porte sur le format grille/chronologique et l'entrée par salle, pas sur la navigation temporelle), et le site n'affiche de toute façon que `currentlyValid()` — ajouter cette navigation nécessiterait d'abord de décider quoi faire des ~110 semaines d'historique déjà en base (jamais purgées par le scraper) ; pourra être demandé séparément si besoin.

Tests : suite `Cinema*`/`PublicContentPagesTest` (34 tests) entièrement verte sans aucune modification — `zone` a un défaut (`complexe`) qui ne casse aucun test existant créant une `Cinema` sans ce champ, et `<x-cinema.screening-time>` n'ayant pas changé, tous les tests qui en dépendent (y compris ceux qui vérifient le label "Dimanche 18:00"/désactivation de lien expiré sur CETTE MÊME page salle) passent sans changement. Rendu vérifié manuellement (test jetable, supprimé après coup) avec un scénario à 2 films/plusieurs jours : placement correct par colonne-jour, repli image par défaut propre pour un film sans affiche.

## 69. Widget météo + pages transports Tisséo (14/10/2026, demande client — roadmap "élargir la couverture")

Deux premiers chantiers d'une feuille de route plus large (agenda : nouvelles salles/Facebook events ; cinéma : salles indépendantes déjà toutes couvertes en réalité, voir audit ci-dessous ; contenu utilitaire météo/transports/marchés/déchèteries).

**Widget météo + qualité de l'air** (`App\Services\Weather\OpenMeteoService`, `x-site.weather-widget` sur la home) — Open-Meteo choisi : gratuit, sans clé API pour ce volume (un seul point géographique, mis en cache 30 min). Deux appels indépendants (prévisions + qualité de l'air, 2 hôtes Open-Meteo distincts), chacun dans son propre `try/catch` : un widget d'usage quotidien ne doit JAMAIS faire planter ni ralentir la home si l'un des deux services est indisponible — `current()` retourne `null` dans ce cas, le composant Blade ne rend alors rien plutôt qu'un encadré cassé. Codes météo WMO regroupés par famille visuelle (clair/nuageux/brouillard/pluie/neige/orage), pas un libellé par code exact (inutile pour un simple widget homepage). Indice de qualité de l'air : seuils officiels European AQI (0-20 Bon, 20-40 Moyen, 40-60 Dégradé, 60-80 Mauvais, 80-100 Très mauvais, 100+ Extrêmement mauvais).

⚠️ Piège de test réel rencontré : `Http::fake(['api.open-meteo.com/*' => ...])` interceptait AUSSI, à tort, les appels vers `air-quality-api.open-meteo.com` (sous-chaîne du pattern trouvée dans le nom d'hôte) — corrigé en utilisant des patterns de fake entièrement qualifiés (schéma + chemin complet), pas seulement l'hôte.

**Pages transports Tisséo** (`/transports`, `/transports/{slug}`, `App\Console\Commands\ImportTisseoGtfs`, hebdomadaire) — ⚠️ décision d'architecture prise après avoir réellement téléchargé et inspecté le flux GTFS officiel (`data.toulouse-metropole.fr`, licence ODbL, republié chaque jour) AVANT d'écrire le moindre code : 16 Mo, **1,3 million de lignes** dans `stop_times.txt` pour 55 329 trajets sur la fenêtre glissante complète (3-4 semaines). Répliquer fidèlement tout ça en base, réimporté chaque jour pour suivre la fenêtre, aurait été un vrai chantier d'ETL récurrent hors de proportion avec la demande ("contenu utilitaire à très faible effort"). Client consulté explicitement sur ce point (3 options : résumé par ligne / réplique complète quotidienne / reporter) — a choisi le résumé par ligne.

Choix retenu : ne garder que des métriques DISTILLÉES par ligne (premier/dernier départ, fréquence indicative, arrêts desservis), calculées une seule fois par import à partir d'une SEULE journée représentative (le premier mercredi à partir d'aujourd'hui — un mercredi hors vacances/week-end est le jour le plus "normal"). Résultat : ~12 700 trajets à traiter au lieu de 55 000+, et `transport_lines` ne contient jamais plus de ~123 lignes (une par ligne Tisséo réelle : 2 métro, 1 tram, 1 téléphérique Téléo, ~119 bus), jamais un historique d'horaires brut — table entièrement régénérée à chaque import (pas d'historique à garder). `calendar.txt` est vide dans le flux Tisséo (calendrier 100% par exceptions via `calendar_dates.txt`, pas de motif hebdomadaire) — la journée représentative est donc résolue en filtrant ce fichier sur une date précise, pas en lisant un motif lundi-dimanche.

Pas de temps réel (choix client explicite, "GTFS statique" — le temps réel nécessiterait l'API GTFS-RT/une clé Tisséo, volontairement hors scope). Pas de JSON-LD sur la fiche ligne : schema.org n'a pas de type adapté à "une ligne de transport en commun" (`BusTrip`/`Trip` désignent un trajet précis, pas une ligne) — mieux vaut aucune donnée structurée qu'un type inapproprié (même leçon que l'audit Search Console du 02/10/2026 sur les `Event`, §67 : un mauvais typage structuré est lui-même une source d'erreurs GSC).

Importeur vérifié en conditions réelles (pas seulement sur fixture) : exécuté contre le VRAI flux Tisséo avant d'écrire les tests — 122 lignes importées en 5,6 s / 72 Mo de pic mémoire, données cohérentes vérifiées à la main (Tramway T1 04:45→00:40, Métro A 05:15→00:00 ~2 min, Téléo 3 arrêts ~1 min). Tests automatisés (`ImportTisseoGtfsTest`) sur une archive GTFS minimale construite dans le test lui-même (mêmes en-têtes/formats que le flux réel) plutôt que le fichier réel (trop volumineux pour la CI) : résumé correct, ligne sans aucun trajet le jour représentatif ignorée (pas créée avec des données vides), table bien régénérée (pas d'accumulation), échec de téléchargement géré proprement.

⚠️ Même piège `Http::fake()` que pour la météo ci-dessus, rencontré une seconde fois : `WebCronTest::test_redirects_audit_only_runs_on_sunday` (qui exécute `webcron:run` un dimanche simulé) déclenchait un VRAI téléchargement du flux Tisséo de 16 Mo à chaque passage de ce test (la nouvelle tâche hebdomadaire `transport:import-tisseo-gtfs` tourne le même jour que `redirects:audit`, voir `RunWebCron`) — invisible fonctionnellement (le test passait quand même) mais +20 secondes et une dépendance réseau réelle en CI. Corrigé en ajoutant un `Http::fake()` ciblé sur l'URL Tisséo dans ce test.

Recherche par arrêt desservi et recherche d'itinéraire entre 2 arrêts ajoutées ensuite, voir §70 (`transport_lines.stops` reste un simple JSON pour l'affichage de la fiche ligne — la vraie table `transport_stops` ajoutée en §70 sert uniquement à la recherche d'itinéraire). Toujours pas de "prochain passage en temps réel" (nécessiterait l'API GTFS-RT, hors scope actuel).

**Audit en passant (cinéma, roadmap point #5)** : "ajouter l'ABC et Utopia" était déjà fait avant même cette session — vérifié en base de production, les 3 salles (ABC, Utopia-Tournefeuille, Utopia-Borderouge) ont une `ScraperSource` AlloCiné active avec un dernier run réussi. Rien à construire sur ce point.

## 70. Recherche d'itinéraire entre 2 arrêts, avec correspondance (16/10/2026, demande client — "un peu comme dans tisseo.fr, et même si tu peux aller plus loin")

Fait suite à §69 : d'abord un filtre de recherche par arrêt desservi sur `/transports` (substring en PHP sur `transport_lines.stops`, ~123 lignes, voir docblock de `TransportController::index()`), puis une 1re version de recherche d'itinéraire limitée aux trajets directs (même substring, un seul sens par ligne faute d'horaires par arrêt). Le client a ensuite demandé d'aller plus loin ("trajets directs + 1 correspondance, proche de tisséo") — benchmarké en réel AVANT d'engager le chantier (même discipline que §69) : téléchargement + parsing + insertion réelle de `stops.txt`/`stop_times.txt`/`trips.txt`/`calendar_dates.txt` pour la journée représentative dans des tables MySQL temporaires (supprimées après coup) : **236 049 lignes stop_times / 10 844 trajets / 5 731 arrêts**, ~46 s d'import (poste de dev, le goulot étant l'insertion des stop_times, ~29 s), **90 Mo de pic mémoire** (confortable sur les 1024 Mo de prod, confirmé par SSH), et ~700-800 ms par recherche avec les bons index. Verdict : aucun risque mémoire/requête réel, le seul vrai risque est le temps d'exécution HTTP si cet import est empilé dans la même requête que `webcron:run` (déjà chargé : sitemap + scraping cinéma + ~15 sources agenda).

**Architecture retenue suite à ce constat** : 3 nouvelles tables (`transport_stops`, `transport_trips`, `transport_stop_times` — régénérées entièrement à chaque import, même principe que `transport_lines`), alimentées par une commande et un WebCron **VOLONTAIREMENT SÉPARÉS** de l'existant :
- `App\Console\Commands\ImportTisseoSchedule` (`transport:import-tisseo-schedule`) — même flux GTFS et même journée représentative que `ImportTisseoGtfs`, mais re-téléchargés/recalculés indépendamment (pas d'état partagé entre les 2 commandes, déclenchées à des horaires différents). Pas de clé étrangère entre `transport_trips.gtfs_route_id` et `transport_lines` : le lien se fait uniquement en LECTURE, au moment de la recherche.
- `App\Http\Controllers\WebCronTransportController`, route `/webcron-transport/{token}`, secret séparé `WEBCRON_TRANSPORT_SECRET` — 2e tâche à paramétrer dans le manager Infomaniak, à un horaire différent du WebCron principal (voir README.md). `routes/console.php` a aussi sa propre ligne `Schedule::` (mercredi 03:00, utile en local uniquement).

`TransportController::journey()` entièrement réécrit (l'ancienne version substring/JSON est supprimée, pas gardée en repli) : self-jointure sur `transport_stop_times` pour les trajets directs (regroupés par ligne, pas par trajet individuel), et pour la correspondance, 2 requêtes bornées (arrêts atteignables en 1 saut depuis le départ / pouvant atteindre l'arrivée en 1 saut) plutôt qu'une requête par arrêt candidat (le nombre d'arrêts candidats n'est pas borné à l'avance, pas de risque de N+1).

⚠️ **Bug réel trouvé et corrigé en vérifiant contre les vraies données** (pas seulement les fixtures de test) : la 1re version de la recherche de correspondance regroupait les arrêts candidats par `transport_stop_id` EXACT. Or un pôle d'échange réel comme "Université Paul Sabatier" (Téléo ↔ Métro B) a **16 `stop_id` GTFS différents partageant ce même nom** (1 par quai/ligne — convention GTFS standard, aucun `parent_station` importé ici). Conséquence : un groupement par `stop_id` exact ne trouvait QUASIMENT JAMAIS de correspondance entre 2 MODES différents, puisque chaque mode arrive sur un quai différent — exactement le cas d'usage principal de la fonctionnalité ("changer de bus à métro"). Repéré en testant manuellement une vraie paire d'arrêts (Oncopole → Borderouge, un trajet Téléo→Métro B bien réel) qui ne remontait aucun résultat alors qu'elle aurait dû. Corrigé en regroupant par NOM d'arrêt (jointure sur `transport_stops.name`) plutôt que par id — risque assumé en échange : un nom générique répété dans plusieurs quartiers (ex. "Mairie") pourrait suggérer une correspondance homonyme mais physiquement différente, jugé préférable à l'inverse (ne jamais proposer les vraies correspondances multimodales). Test de non-régression dédié dans `TransportLinesTest` (2 `TransportStop` différents partageant le même nom). Les tests écrits AVANT cette découverte ne l'avaient pas révélée : leur fixture (`createSchedule()`) déduplique les arrêts par nom via `firstOrCreate`, donc un seul `stop_id` par nom — un angle mort de test à garder en tête si d'autres correspondances multimodales sont ajoutées plus tard.

Vérifié en conditions réelles après le correctif (pas seulement sur fixtures) : Basso Cambo → Jean Jaurès (direct, Métro A, 1 arrêt) et Oncopole → Borderouge (1 correspondance réelle, Téléo → Université Paul Sabatier (2 arrêts) → Métro B (18 arrêts)) — résultats cohérents avec la géographie réelle du réseau Tisséo.

## 71. Digest newsletter quotidien envoyé automatiquement, sans intervention manuelle (12/11/2026, demande client)

Demande client : *"pour les annonces, évènements, annuaires, et news validés, faire un envoi automatique vers tous les abonnés pour leur dire la nouveauté avec un template professionnel sans mon intervention (sans intervention manuelle)."* Revient explicitement sur le garde-fou du §36 ("n'envoie à personne d'autre que moi avant mon GO") pour CES déclenchements automatiques précis — le reste (newsletter manuelle créée dans l'admin, digest de scraping agenda/cinéma) garde le fonctionnement "brouillon uniquement" d'origine.

Problème identifié avant d'implémenter (clarifié avec le client) : `App\Observers\NewsletterDraftObserver` crée déjà UN brouillon PAR fiche publiée (annuaire/actualité/annonce) — en faire un envoi immédiat et automatique à chaque fiche spammerait les abonnés si plusieurs fiches sortent le même jour (plusieurs emails séparés à ~1460 destinataires en quelques heures). Arbitrage retenu : **un seul digest quotidien groupé**, construit et envoyé automatiquement par le WebCron existant (une fois par jour), plutôt qu'un envoi par fiche.

Implémentation :
- `App\Observers\NewsletterDraftObserver` étendu à `Event` (nouveau trigger `event_published`), filtré sur `source = 'user_submitted'` comme `SubmitterSubscriptionObserver` (§ précédent) — les événements scrapés (plusieurs/jour) n'en génèrent jamais.
- `App\Services\Newsletter\EntityDigestSender::build()` : regroupe tous les brouillons `status = draft` des 4 triggers (`listing_published`/`news_published`/`classified_published`/`event_published`) en UN SEUL email récapitulatif (`emails/partials/entity-digest.blade.php`, groupé par catégorie), puis marque les brouillons sources `status = merged` (jamais supprimés, traçabilité Filament) — qu'ils finissent ou non dans le digest (une fiche dépubliée entre-temps est simplement ignorée du rendu, sans bloquer les prochains passages).
- `App\Console\Commands\Newsletter\SendEntityDigest` (`newsletter:send-entity-digest`) : construit le digest puis l'envoie immédiatement via `NewsletterSender::sendToAll()` — SAUF si `NEWSLETTER_SENDING_ENABLED=false`, où le digest reste en `draft` (demande explicite du client de garder ce coupe-circuit général même pour cet envoi automatique).
- Appelée depuis `App\Console\Commands\RunWebCron::handle()`, avec un second `queue:work --stop-when-empty` juste après (le premier, en tout début de méthode, a déjà tourné avant que ce digest n'existe — sans ce second passage, l'envoi réel attendrait le webcron du lendemain).
- `NewsletterResource` (Filament) : nouveau statut `merged` (badge gris, "Fusionnée dans un digest"), bouton "Envoyer à tous les abonnés" visible uniquement sur `status = draft` (plus seulement `!== sent`).

Non couvert par cette demande, volontairement inchangé : la newsletter de relance (§36/§40, création manuelle dans l'admin) et le digest de scraping agenda/cinéma (`ScrapingDigestBuilder`, §36) restent `draft` uniquement, envoi manuel après le "GO" du client.

## 72. Audit concurrentiel SEO/GEO par rubrique (13/11/2026, demande client)

Demande client : *"Analyse chaque entité principale de toulouseweb (annuaire, cinéma, actualités, agenda, Théâtre, annonces, transports) par rapport a d'autre site sur le résultat de recherche des moteurs de recherche comme google car certains sont presque non identifié... Exemple, j'ai mis dans google 'cinéma à toulouse', et cinéma de toulouseweb n'y est pas. Fait de même aussi pour les résultats sur les recherches IA (ChatGPT, Gemini, ...)"*. 4e audit SEO/GEO du projet (après §24/§25/§32) — recherches web réelles sur les 6 requêtes représentatives (une par rubrique, Théâtre inclus via /agenda/theatre) confirment : ToulouseWeb n'apparaît dans AUCUNE, même en page 2-3. Analyse complète (paysage concurrentiel, diagnostic, plan d'action priorisé, limites de vérification des moteurs IA) livrée dans un document dédié (lien communiqué au client).

Deux bugs réels trouvés et corrigés (portée : les 6 pages de catégorie principales, exactement celles visées par le client) :

1. **Titres SEO tronqués perdant le suffixe de marque** — `SeoResolverService::limitIfNeeded()` : 114 des 1294 titres personnalisés en base dépassent 70 caractères ; `Str::limit(..., preserveWords: true)` reculait alors au dernier mot ENTIER avant la coupe, qui tombe souvent juste après un tiret/une barre séparateur de titre (`"... Salles - ToulouseWeb"` → `"... Salles -…"`, perdant tout le suffixe de marque). Reproduit en direct sur `/cinema` en production. Corrigé en retirant toute ponctuation de séparation résiduelle avant d'ajouter l'ellipse.
2. **Aucune donnée structurée sur les pages de catégorie** — seules les fiches détail (salle, film, événement, fiche annuaire...) portaient du schema.org ; `/cinema`, `/agenda` (+ `/agenda/theatre`), `/annuaire`, `/annonces`, `/transports`, `/actualites` n'en avaient aucune. Ajout d'un `ItemList` sur chacune (cinémas pour `/cinema` — l'intention de recherche réelle derrière "cinéma à Toulouse" est de trouver une SALLE, pas un film, confirmé en comparant aux pages concurrentes qui ressortent sur cette requête). `/llms.txt` (déjà en place, voir ci-dessous) complété : la section Transports manquait.

⚠️ Piège rencontré en testant : `collect($paginator)` sur un `LengthAwarePaginator` ne donne PAS ses items mais sa représentation `jsonSerialize()` (métadonnées de pagination incluses) — `collect($paginator->items())` est la forme correcte, découvert via un test qui échouait avec "Call to a member function publicUrl() on int".

**Diagnostic honnête communiqué au client** : les concurrents qui dominent sont soit institutionnels (mairie, office de tourisme — autorité quasi-impossible à égaler), soit nationaux avec autorité de domaine accumulée sur des milliers de pages similaires, soit les sites officiels des lieux eux-mêmes. Ni les 2 bugs ci-dessus ni aucun autre correctif de code ne peut, à court terme, faire dépasser ToulouseWeb face à ce type de concurrent sur des requêtes génériques — c'est un problème d'autorité de domaine/liens entrants, pas de code, déjà 4 fois audité techniquement. Recommandation : cibler des requêtes longues et précises (horaires du jour, "cette semaine", par quartier) où la fraîcheur du contenu peut rivaliser, plutôt que les termes génériques.

**Recherche IA (ChatGPT/Gemini)** : aucun outil disponible ne permet d'interroger ces assistants en direct pour vérifier une citation réelle — limite explicitement communiquée au client plutôt que des résultats inventés. `/llms.txt` existait déjà (voir son propre docblock, `LlmsTxtController`) ; les deux systèmes s'appuient largement sur l'index des moteurs de recherche classiques pour une question locale, donc les mêmes leviers (liens entrants, citations) servent les deux objectifs à la fois.

## 73. Lien "Mariages" du menu annuaire en 404 (16/11/2026, signalé par une cliente de l'annuaire)

Signalement : Louise Dentelle (créatrice de robes de mariée, fiche annuaire rubrique Mariage) rapporte que la rubrique ne fonctionne pas. Cause : `components/site/header.blade.php` (`$annuaireNav`) pointait en dur vers `/annuaire/mariages` (avec "s") alors que la catégorie existe en base sous le slug `mariage` (sans "s", id 58) — `ListingController::index()` fait un lookup exact par slug (`Category::where('slug', $categorySlug)`) et 404 si aucun match. Corrigé en alignant le href sur le slug réel.

⚠️ En vérifiant les autres entrées du même menu par requête directe en base (pas seulement par nom affiché, qui masque les doublons — `Category::pluck('slug', 'name')` est trompeur ici : plusieurs catégories partagent le même nom affiché avec des slugs différents, ex. "Enfants" existe en `enfants` ET `enfants-2`), "Restaurants"/"Enfants"/"Sports"/"Spectacles" correspondent bien à une catégorie top-level existante — seul "Mariages" était cassé. En revanche **"Sorties & Loisirs" → `/annuaire/sorties` ne correspond à AUCUNE catégorie existante** (aucune catégorie "sortie*" en base ; la plus proche serait "Loisirs", slug `loisirs`, id 56) — probablement cassé aussi en production, mais non corrigé ici faute de certitude sur l'intention (renommer le lien vers "Loisirs" ? créer la catégorie ? un `Redirect` manuel existe peut-être déjà en prod) : à confirmer avec le client avant correctif.

Test de non-régression ajouté (`AnnuaireMenuLinksTest`) : vérifie que chaque lien annuaire du menu (sauf celui identifié comme douteux ci-dessus) résout bien vers une catégorie existante, pour détecter ce type de dérive à l'avenir.

## 74. Espace client pour les annonces, 1re étape (16/11/2026, demande client)

Demande client, suite à une réclamation réelle (Mme Alves de Sousa, via le formulaire de contact) : *"j'ai mis une annonce en ligne mais je souhaite la modifier car je ne veux pas que mes coordonnées apparaissent de cette manière"*. Le client avait proposé un espace client complet (compte, campagne d'emailing à tous les déposants historiques, 4 entités) — scopé avec lui en plusieurs étapes avant implémentation (risque de sécurité si le mécanisme d'accès est mal conçu, impact large sur plusieurs entités). **Cette étape 1 couvre uniquement les annonces (`Classified`)** — annuaire/agenda/actualités viendront dans une étape suivante, une fois ce premier mécanisme éprouvé en production.

Constat qui a limité le périmètre : seuls `Event` et `News` avaient déjà un `submitter_email` distinct du contact affiché publiquement ; `Classified` et `Listing` n'avaient qu'un champ de contact unique, à la fois affiché ET utilisé pour identifier le déposant — risque qu'un déposant change son email de contact et perde l'accès à son propre espace. Pour `Classified`, un `submitter_email` dédié a donc été ajouté, capturé une seule fois à la création et jamais modifié ensuite (voir docblock de la migration). `Listing` reste hors scope : ~2978 fiches historiques migrées du legacy n'ont aucun email de déposant fiable (champ libre non structuré, voir §ListingController) — seuls les nouveaux dépôts post-refonte pourraient en bénéficier, à décider séparément.

Architecture (délibérément alignée sur l'existant, pas de nouvelle brique) :
- **Accès par lien** : même pattern que `NewsletterSubscriber::unsubscribe_token` — un token opaque (`Str::random(48)`) en colonne (`Classified::edit_token`, généré dans `booted()`), vérifié par simple lookup (`Classified::where('edit_token', $token)`). Pas de compte/mot de passe, pas de nouvelle table de tokens, pas d'expiration (même limite assumée que l'existant newsletter).
- **Jamais d'écrasement direct du contenu publié** : une modification soumise via `/annonces/mon-espace/{token}` (PUT, `ClassifiedController::updateEditSpace()`) n'écrit QUE dans `Classified::pending_changes` (colonne JSON) — le `status` et les colonnes publiées restent inchangés, une annonce déjà en ligne continue de s'afficher normalement pendant que la modification attend une relecture. (Réutiliser `status=pending` comme pour un nouveau dépôt aurait eu pour effet de DÉPUBLIER une annonce déjà en ligne le temps de la relecture — effet de bord jugé inacceptable pour une simple modification.)
- **Validation admin** : nouvelle action Filament "Voir / appliquer la modification" sur `ClassifiedResource` (visible uniquement si `pending_changes` n'est pas vide) + badge dans la liste + affichage en lecture seule (`Forms\Components\KeyValue`, désactivé) sur la fiche d'édition. `Classified::applyPendingChanges()` fusionne `pending_changes` dans les colonnes réelles puis vide la colonne — ne touche jamais `status`.
- **Email** : `App\Mail\SubmitterNotification` / `App\Support\SubmitterNotifier`, nouvelle paire de classes **volontairement distincte** de `AdminNotification`/`AdminNotifier` (qui ne doit JAMAIS être envoyée à un visiteur, voir son docblock) — même structure générique (heading/lines/actionUrl), envoi synchrone pour la même raison (pas de worker de file permanent). Le lien d'espace client n'est envoyé qu'une seule fois, à la création de l'annonce — comme pour le lien de désinscription newsletter, le perdre signifie devoir recontacter l'équipe.

Routes : `/annonces/mon-espace/{token}` (GET, formulaire) et (PUT, soumission, `throttle:10,1`) — placées avant `/annonces/{slug}` (wildcard), même piège que `/annonces/deposer` déjà documenté ailleurs.

Non couvert par cette étape, volontairement reporté : campagne d'emailing aux déposants historiques (n'a de sens qu'une fois le mécanisme étendu aux autres entités et le volume réel mesuré **en production**, la base locale étant vide sur ces colonnes), modification de la catégorie/des photos depuis l'espace client (formulaire limité aux champs texte pour cette 1re étape), et `Listing` (voir plus haut).

## 75. Espace client, étapes 2 et 3 : agenda, actualités, annuaire (16/11/2026)

Suite logique de l'étape 1 (§74) — mêmes briques, mêmes garanties, appliquées aux 3 entités restantes. Un seul fichier de migration pour les 3 tables (`2026_11_16_110000_add_edit_space_to_events_news_listings_tables.php`), `edit_token`/`pending_changes` partout, `App\Mail\SubmitterNotification`/`App\Support\SubmitterNotifier` réutilisés tels quels (aucune nouvelle classe mail).

**Étape 2 — `Event` et `News`** : les deux avaient déjà un `submitter_email` fiable (formulaires publics `/agenda/proposer` et `/actualites/proposer`, ajouté le 12/11/2026) — seuls `edit_token`/`pending_changes` manquaient. `Event::booted()`/`News::booted()` ne génèrent un `edit_token` que si `submitter_email` est renseigné (toujours vrai pour un dépôt public, jamais pour un événement scrapé ou un article créé depuis l'admin). Routes `/agenda/mon-espace/{token}` et `/actualites/mon-espace/{token}`, vues `agenda/edit-space.blade.php`/`actualites/edit-space.blade.php`, formulaires limités aux mêmes champs texte que l'étape 1 (catégorie/lieu/photo exclus pour l'instant).

**Étape 3 — `Listing`** : seule entité où `submitter_email` n'existait pas du tout. Ajouté, mais **volontairement facultatif** — le formulaire `/annuaire/deposer` n'exige toujours pas d'email (`email` reste `nullable`, aucun changement de comportement du formulaire existant) : un dépôt sans email n'a simplement pas d'espace client (`Listing::booted()` ne génère l'`edit_token` que si `submitter_email` est présent, voir `ListingEditSpaceTest::test_submitting_a_listing_without_an_email_has_no_edit_space`). Les ~2978 fiches historiques migrées du legacy (déjà documenté §74) restent hors de portée du mécanisme, sans action requise de notre part — elles n'ont simplement jamais de `edit_token`.

Même garde-fou partout qu'à l'étape 1 : une modification soumise via l'espace client n'écrit jamais dans les colonnes publiées (`pending_changes` JSON uniquement), et une action Filament dédiée ("Voir / appliquer la modification", badge dans la liste + `KeyValue` en lecture seule sur la fiche d'édition) merge la modification dans les vraies colonnes sans jamais toucher `status`.

16 tests ajoutés au total sur les 4 entités (`ClassifiedEditSpaceTest`, `EventEditSpaceTest`, `NewsEditSpaceTest`, `ListingEditSpaceTest`) : génération du lien + email à la soumission, token inconnu → 404, non-écrasement du contenu publié, et application de la modification côté admin (Filament).

Non couvert, volontairement reporté à une étape 4 séparée : la campagne d'emailing aux déposants historiques qui ont un `submitter_email` fiable mais n'ont jamais reçu leur lien (les dépôts créés AVANT ce déploiement — la notification n'est envoyée qu'à la création, voir docblock de `SubmitterNotifier`). Volume réel à mesurer en production avant de la chiffrer/écrire.

## 76. Espace client, étape 4 : rattraper les dépôts existants (16/11/2026)

`php artisan espace-client:backfill-historique` (`App\Console\Commands\Migration\BackfillEditSpaceAccess`) — génère et envoie le lien d'espace client aux dépôts créés AVANT le déploiement des étapes 1/2/3 (voir §74/§75), qui ont donc un contenu publié mais n'ont jamais reçu de lien (`SubmitterNotifier` ne l'envoie qu'à la création).

**Dry-run par défaut** (même convention que les autres commandes `content:*`/`migrate:*` du projet, ex. `DedupeDuplicateEvents`) : affiche les effectifs par entité sans rien écrire ni envoyer. `--send` déclenche réellement l'écriture et l'envoi. **Geste volontairement MANUEL**, jamais câblé au WebCron ni à une migration : contrairement au digest quotidien (§71, un envoi récurrent et réversible dans ses effets), il s'agit ici d'un envoi UNIQUE à potentiellement des centaines de destinataires réels — un mauvais réglage n'est pas rattrapable après coup. Idempotent : relancer sans `--send` après un premier `--send` ne retrouve plus aucune ligne (edit_token déjà renseigné).

Par entité :
- **`Classified`** : seule entité sans `submitter_email` historique — la commande le backfill depuis `contact_email` (l'email que le déposant a lui-même saisi à la soumission), puis génère `edit_token`.
- **`Event`/`News`** : `submitter_email` déjà fiable depuis le 12/11/2026 — seul `edit_token` manquait pour les dépôts créés entre cette date et le déploiement de l'espace client.
- **`Listing`** : **volontairement exclue**, même limite que documentée au §74/§75 (aucun email de déposant fiable pour les ~2978 fiches historiques legacy).

5 tests dédiés (`BackfillEditSpaceAccessTest`) : dry-run n'écrit rien, `--send` backfill bien `Classified`/`Event`/`News`, `Listing` jamais touchée, et un second passage après `--send` ne retrouve plus rien (idempotence).

**Pas encore exécutée en production** — geste manuel à déclencher volontairement une fois les 4 étapes testées en local par le client (demande explicite, 16/11/2026 : *"je ferai un test local après que les quatre étapes soient faites avant de pousser en prod"*).

## 77. Comptes éditeur — "Grande modification" (17/11/2026, demande client)

Demande client (verbatim, "Grande modification") : remplace le modèle "un lien par fiche" des §74-76 par de vrais comptes avec mot de passe — *"migrer tous les mails/contacts ayant fait de la publication... vers la liste des utilisateurs avec un rôle éditeur"*, *"envoyer un lien sécurisé... une fois cliqué, renvoi vers une fiche d'inscription... pour se connecter à tout moment et gérer ses publications"*, bouton "Se connecter" dans le header, édition à champs complets, mention de modération, et un envoi en masse des invitations.

### Décision d'architecture : comptes séparés de `users`/Filament, pas un rôle Spatie de plus

Le client demandait un "rôle éditeur" — explicitement refusé en l'état sur `App\Models\User` après lecture du code existant : `User::canAccessPanel()` ([app/Models/User.php:63](app/Models/User.php#L63)) autorise l'accès à l'admin Filament à **tout** compte ayant au moins un rôle Spatie (généricité volontaire, voir son propre docblock — "créer un nouveau rôle... n'aurait silencieusement donné accès à rien tant que cette liste n'aurait pas été mise à jour", logique conçue pour les rôles STAFF). Ajouter un rôle "éditeur" sur `users` aurait donc, par construction, donné à chaque déposant public un accès à `/admin`.

Retenu à la place : table ET guard Laravel **complètement séparés** (`App\Models\Editor`, guard `editor`, voir `config/auth.php` et le docblock de la migration `create_editors_table`) — `Editor` n'implémente pas `FilamentUser`, aucun chemin possible vers l'admin. Bénéfice secondaire : la liste "Utilisateurs" de l'admin (réservée au staff) ne se retrouve pas noyée sous des centaines de comptes publics.

### Architecture

- **`editors`** (migration `create_editors_table`) : `email` unique, `password` NULLABLE (compte "en attente" tant qu'aucun mot de passe n'est choisi), `invitation_token` (même pattern opaque que `NewsletterSubscriber::unsubscribe_token`, voir §74).
- **`editor_id`** ajouté sur `classifieds`/`events`/`news`/`listings` (nouvelle colonne, PAS une réutilisation de `classifieds.user_id` qui référence `users` et reste documenté "legacy only" — mélanger les deux aurait confondu auteur STAFF historique et compte PUBLIC).
- **`App\Http\Controllers\EditorAuthController`** : inscription via jeton (`invitation()`/`register()` — redirige vers la connexion si déjà inscrit, demande client explicite), connexion, déconnexion, mot de passe oublié/réinitialisation via `Password::broker('editors')` (le broker natif Laravel gère la génération/expiration du jeton ; seul le CANAL d'envoi est remplacé par `Editor::sendPasswordResetNotification()` pour réutiliser `App\Mail\SubmitterNotification`, cohérent avec le reste du projet qui n'utilise jamais le système de Notifications Laravel).
- **`App\Http\Controllers\EditorDashboardController`** : "Mes publications", toutes entités confondues pour l'éditeur connecté (`$editor->classifieds()`/`events()`/`news()`/`listings()`).
- **Édition à champs complets (point 4)** : `ClassifiedController::editOwned()`/`updateOwned()` (pilote — même modèle à répliquer sur les 3 autres entités) : mêmes champs que le formulaire de dépôt (`annonces/create.blade.php`), y compris catégorie et photo, par opposition aux routes `*.editSpace` par jeton (§74, champs volontairement limités, toujours fonctionnelles pour les liens déjà envoyés). Ownership vérifiée par `editor_id === Auth::guard('editor')->id()`, jamais par un jeton dans l'URL.
  - ⚠️ Un upload de photo ne peut pas tenir dans la colonne JSON `pending_changes` : la nouvelle photo est sanitisée vers un fichier TEMPORAIRE (`ImageSanitizer::sanitizeToTempFile()`, même mécanisme que `store()`) dont le chemin est gardé sous la clé spéciale `_pending_photo_path` — `Classified::applyPendingChanges()` l'extrait et ne l'ajoute à la vraie collection média qu'au moment où l'admin valide, jamais avant.
- **Header** (`components/site/header.blade.php`) : bloc "Se connecter"/"Mon compte" testé sur le guard `editor` spécifiquement (`@auth('editor')`) — un admin qui navigue sur le site public sans être connecté sur CE guard voit "Se connecter" normalement, aucune interférence avec son état de connexion Filament (guard `web` totalement indépendant).
- **Mention de modération (point 6)** : bandeau explicite sur le tableau de bord et chaque formulaire d'édition ("sera revue par notre équipe avant d'être visible en ligne") — la mécanique elle-même (`pending_changes`, jamais d'écrasement direct du contenu publié) existait déjà depuis le §74, seule la formulation explicite manquait.
- **`php artisan editeurs:migrer-historique`** (point 1, dry-run par défaut, `--commit`) : un seul `Editor` par email DISTINCT (insensible à la casse) à travers les 4 entités, toutes ses publications rattachées via `editor_id`. N'envoie aucun email (séparé du point 5).
- **`php artisan editeurs:envoyer-invitations`** (point 5, dry-run par défaut, `--send`) : envoie à chaque éditeur **pas encore inscrit** son lien personnel. Précision de vocabulaire tranchée avec le client : ce n'est PAS la fonctionnalité "Newsletter" existante de l'admin (`App\Models\Newsletter`, contenu identique à toute la liste `NewsletterSubscriber`) — chaque destinataire ici reçoit un lien UNIQUE, ce qui impose un envoi individuel (même mécanique que `SubmitterNotifier`, pas de nouvelle classe mail).

### Sécurisation anti-robot (demande client explicite)

Pas d'inscription publique ouverte : le seul chemin vers `register()` est un `invitation_token` de 48 caractères envoyé par email — ni deviner ni forcer en masse un tel jeton n'est praticable, ce qui écarte déjà l'essentiel du risque "inscription en masse par des robots" sur cette page précise. `register()`/`login()`/mot de passe oublié restent néanmoins protégés par honeypot + `throttle:5,1` + reCAPTCHA (`App\Rules\Recaptcha`, même convention que les formulaires de dépôt publics) en défense en profondeur.

### Bug réel trouvé et corrigé en testant

`auth:editor` (middleware Laravel générique `Illuminate\Auth\Middleware\Authenticate`, PAS la sous-classe de Filament qui, elle, a son propre `redirectTo()`) renvoyait "Route [login] not defined" sur `/mon-compte` sans session — ce projet n'a jamais eu de route nommée `login` (pas de Breeze/Fortify). Corrigé avec `Authenticate::redirectUsing(fn () => route('editeur.connexion'))` dans `AppServiceProvider::boot()`, sans risque de collision avec l'admin (sa propre sous-classe Filament ignore ce callback statique).

### Édition à champs complets répliquée sur les 4 entités

Le pilote `ClassifiedController::editOwned()`/`updateOwned()` ci-dessus a été répliqué sur `Event`/`News`/`Listing` (demande client, 17/11/2026 : *"oui, applique pour les 3 entités restantes"*) — "Mes publications" pointe désormais partout vers une édition à champs complets, plus aucune entité ne repose sur les routes `*.editSpace` par jeton (§75, champs limités) pour un éditeur connecté (ces routes restent fonctionnelles pour les liens déjà envoyés avant ce déploiement).

Deux cas de figure selon que le champ "catégorie"/"média" de l'entité est une vraie colonne ou une relation/collection :
- **`News`** : `category_id` (belongsTo) et `image` sont déjà de vraies colonnes — `applyPendingChanges()` reste un `update()` générique, aucune clé spéciale.
- **`Event`** : `venue_name`/`venue_address`/`image` sont de vraies colonnes (pas de souci), mais `categories()` est many-to-many — gardé sous `_pending_category_id` dans `pending_changes`, `sync()` appliqué séparément par `Event::applyPendingChanges()`. Pas de ré-création/liaison d'`Area` ici (contrairement à `EventController::store()`) : `venue_name`/`venue_address` écrasent simplement l'affichage via les accesseurs déjà existants (`venueDisplayName()`/`venueDisplayAddress()`), sans toucher `area_id`.
- **`Listing`** : même double cas que `Classified` (photo) ET `Event` (catégorie) à la fois — `category_id` (many-to-many) sous `_pending_category_id`, `logo` (collection média) sous `_pending_logo_path`, les deux extraits et appliqués séparément par `Listing::applyPendingChanges()`. `tier` (gratuite/payante) volontairement exclu de l'édition — implication de facturation hors scope.

8 tests supplémentaires (`EditorFullEditTest`) : 403 sur la fiche d'un autre éditeur (Event/News/Listing), non-écrasement du contenu publié avant validation, et application correcte des clés spéciales (catégorie resynchronisée, logo attaché à la collection média) une fois `applyPendingChanges()` appelé.

26 tests dédiés en tout sur les comptes éditeur (`EditorAccountTest`, `EditorFullEditTest`, `MigrateHistoricalSubmittersToEditorsTest`, `SendEditorInvitationsTest`) : inscription/connexion/déconnexion, jeton inconnu/déjà utilisé, honeypot, tableau de bord filtré par propriétaire, migration historique idempotente (fusion par email insensible à la casse), invitations jamais renvoyées à un compte déjà inscrit.

## 78. Bug réel trouvé et corrigé : formulaires publics sans retour visible en cas d'échec (17/11/2026, signalé par le client)

Signalement client, en testant l'inscription espace éditeur en conditions réelles (lien reçu par email, vrai navigateur) : *"quand je valide le formulaire sur Créer mon espace, rien ne se passe : sans message erreur ni validation. Aussi pour la page de login... il faut toujours une message erreur ou validation partout où il y a un formulaire."*

**Diagnostic** (reproduit en direct avec `curl` + jeton CSRF/session réels, pas seulement via les tests automatisés — `phpunit.xml` désactive reCAPTCHA globalement, ce qui masquait le problème à la suite de tests) : `App\Rules\Recaptcha` exige bien `recaptcha_token` dès que `RECAPTCHA_SECRET_KEY` est configuré (vrai même en local, voir `.env`) — la validation échouait donc réellement côté serveur (`recaptcha_token` absent/invalide), Laravel redirigeait vers la page précédente avec l'erreur flashée en session... mais **aucune vue du site, nulle part, n'affichait d'erreur pour ce champ précis** (ni pour les honeypots `website`/`url_verification`) : seuls les champs couverts par un `<x-ui.field-error name="...">` EXPLICITE l'étaient. Résultat : la page se rechargeait à l'identique, sans le moindre indice visible — exactement le symptôme "rien ne se passe" signalé.

**Portée du correctif, volontairement étendue à tout le site** (pas seulement l'espace éditeur signalé) : un `grep` a confirmé qu'AUCUN des 21 formulaires publics du projet n'avait de résumé d'erreurs générique. Nouveau composant `<x-ui.form-errors />` ([resources/views/components/ui/form-errors.blade.php](resources/views/components/ui/form-errors.blade.php), `$errors->all()`) posé sur les 21 : les 4 formulaires de dépôt public (annonces/agenda/actualités/annuaire), contact, newsletter (home), avis film (cinema), les 4 pages d'auth éditeur (inscription/connexion/mot de passe oublié/réinitialisation), et les 8 formulaires d'édition (4 "complets" + 4 "lite" par jeton, voir §74-77).

**Deuxième correctif, robustesse JS** (`resources/js/recaptcha.js`) : la Promise `grecaptcha.execute()` n'avait de filet que pour un ÉCHEC explicite (`.catch()`) — si elle ne résout NI ne rejette (script Google chargé mais sans réponse, observé en local), le formulaire restait bloqué indéfiniment, sans jamais atteindre le serveur ni afficher quoi que ce soit. `Promise.race()` avec un délai de 4s garantit désormais que le formulaire part toujours, avec ou sans jeton (le serveur reste fail-open sans jeton si reCAPTCHA est injoignable). `npm run build` relancé (fichier JS compilé via Vite, pas de hot-reload Blade).

Message d'erreur obtenu après correctif, confirmé en conditions réelles (`curl`, cookies de session réels) : *"Le champ recaptcha token est obligatoire."* — message par défaut de la règle Laravel `required` (ajoutée par `Recaptcha::rules()` quand une clé est configurée), pas le message personnalisé de `App\Rules\Recaptcha::validate()` (qui ne s'exécute que si le champ est présent) — correct mais un peu technique, amélioration cosmétique possible plus tard (`lang/fr/validation.php`, attribut personnalisé), non bloquante.

3 tests dédiés (`FormErrorsVisibilityTest`) : reconfigurent `RECAPTCHA_SECRET_KEY` en test (désactivé globalement par `phpunit.xml`, seul moyen de reproduire réellement cette validation) et vérifient que l'erreur est désormais VISIBLE sur la page d'inscription éditeur, la page de connexion éditeur, et le formulaire de contact (échantillon représentatif des 21 formulaires corrigés).

**Bonus, même session** : `App\Rules\Recaptcha` ignore désormais reCAPTCHA intégralement quand `app()->isLocal()` (demande client, 17/11/2026 : "en local ignore le captcha") — même si les clés de prod sont présentes en local (voir `.env`), friction de test inutile en dev. Sans effet en production (`APP_ENV=production`) ni sur la suite de tests (`APP_ENV=testing`, `phpunit.xml` — `app()->isLocal()` y est toujours `false`), confirmé par les 15 tests `RecaptchaTest` toujours au vert.

## 79. Inscription libre + rattachement automatique à la connexion (17/11/2026, demande client)

Demande client, "Grande modification" suite (verbatim) : *"ajoute aussi l'option de s'inscrire en front : un dropdown (sous-menu) de 'Se connecter', mettre 'S'inscrire' — sur la page login : lien S'inscrire — un formulaire pour s'inscrire — une personne connectée qui veut ajouter une entité, le champ mail doit se remplir automatiquement par son mail (modifiable bien sûr)"*.

**Changement de posture sécurité assumé** : jusqu'ici (§77), l'inscription n'était accessible QUE par jeton d'invitation (48 caractères aléatoires, impraticable à deviner/forcer en masse) — c'était explicitement la raison pour laquelle "éviter les robots" n'exigeait aucune mesure supplémentaire sur cette page précise. Cette demande ouvre délibérément un chemin d'inscription PUBLIC et donc découvrable — `EditorAuthController::signup()` reçoit en conséquence la même protection que les 4 formulaires de dépôt public : honeypot + `throttle:5,1` + reCAPTCHA (`Recaptcha::rules('editeur_inscription')`, même action que l'inscription par jeton).

- **Routes** : `GET/POST /mon-compte/inscription` (sans segment) coexiste avec `GET/POST /mon-compte/inscription/{token}` (§77, inscription par jeton) — pas d'ambiguïté réelle (nombre de segments différent), mais placée avant par convention (plus spécifique d'abord, comme partout ailleurs dans `routes/web.php`).
- **Récupération d'un compte historique** (cas réel à anticiper) : un déposant migré par `editeurs:migrer-historique` (§76) a déjà un `Editor` avec `password` NULL (invitation en attente) AVANT même de s'inscrire lui-même. S'il utilise ce nouveau formulaire plutôt que son lien reçu par email, `signup()` DÉTECTE ce compte existant par email et le COMPLÈTE (mot de passe + nom, `invitation_token` vidé) au lieu d'échouer sur l'unicité de l'email ou de créer un second compte déconnecté de ses publications déjà rattachées (`editor_id`). Un email déjà PLEINEMENT inscrit, lui, reste refusé normalement ("connectez-vous plutôt").
- **Header** (`components/site/header.blade.php`) : "Se connecter" devient un menu déroulant (même pattern Alpine que "Mon compte"/"Annuaire"/"Cinéma") avec "Se connecter" et "S'inscrire" — desktop et mobile.
- **Préremplissage de l'email + rattachement automatique** (point 4) : les 4 formulaires de dépôt public (`annonces/create.blade.php` etc.) préremplissent leur champ email avec `auth('editor')->user()?->email` (reste modifiable, `old()` garde la priorité en cas d'erreur de validation) — ET les 4 `store()` correspondants renseignent désormais `editor_id` depuis `Auth::guard('editor')->id()` quand le déposant est connecté, pour que sa nouvelle publication apparaisse immédiatement dans "Mes publications" sans étape supplémentaire. Reste `null` pour un dépôt anonyme (comportement inchangé, toujours autorisé).

10 tests dédiés (`EditorSelfRegistrationTest`) : page accessible, inscription réussie + connexion automatique, honeypot, email déjà pleinement inscrit refusé, **récupération d'un compte historique non encore inscrit** (avec vérification que ses publications existantes restent visibles après coup), lien présent sur la page de connexion, préremplissage de l'email (connecté vs invité), et rattachement `editor_id` à la soumission (connecté vs anonyme).

## 80. Email de confirmation → création de compte, et édition à champs complets sans l'email (17/11/2026, même journée, demande client)

Deux précisions client sur la "Grande modification" (§76-79), le même jour :

> *"après qu'un nouveau client a publié une entité, peu importe laquelle, changer le mail dont le mail permet juste de modifier l'entité qu'il vient de publier avec le lien pour pouvoir créer son compte pour qu'il administre toutes ses publications."*
> *"pour toutes les entités, permettre de modifier les images, catégories, lieu, etc ... i.e. tous les champs et informations saisies précédemment. Sauf le mail."*

**Point 1 — email de confirmation d'un dépôt ANONYME** : jusqu'ici (§74-75), ce mail pointait vers le lien par jeton propre à CETTE SEULE fiche (`*.editSpace`). Remplacé par le lien de CRÉATION DE COMPTE (ou de connexion si déjà inscrit), qui donne accès à TOUTES ses publications une fois complété — pas seulement celle qu'il vient de déposer.

- `Editor::findOrInviteByEmail(string $email): self` (nouveau, voir docblock) : `firstOrCreate` par email normalisé (minuscules/espaces), même garde-fou anti-doublon que `MigrateHistoricalSubmittersToEditors` (§76). Appelé par les 4 `store()` **uniquement si le déposant n'est pas déjà connecté** (`Auth::guard('editor')->user() ?? Editor::findOrInviteByEmail(...)`) — un déposant déjà connecté est simplement rattaché à son compte existant, aucun email supplémentaire n'est nécessaire (son tableau de bord suffit).
- `Controller::notifySubmitterToManageTheirAccount(Editor, string $title, string $heading)` (nouvelle méthode partagée sur la classe abstraite `App\Http\Controllers\Controller`, pas dupliquée dans les 4 contrôleurs) : lien d'inscription (`editeur.inscription`) si le compte n'est pas encore inscrit, lien de connexion (`editeur.connexion`) sinon — jamais de double-compte pour la même adresse.
- `Listing` reste l'exception documentée (§75/§77) : `email` y est facultatif, `$editor` peut donc être `null` (pas de notification ni de compte créé) si le déposant ne l'a pas renseigné.
- Les routes/liens par jeton (`*.editSpace`, §74-75) restent fonctionnelles pour tout lien déjà envoyé avant ce changement — rien n'est supprimé, seul le contenu des NOUVEAUX emails de confirmation change.

**Point 2 — édition à champs complets, email exclu partout** : `Event`/`News` n'avaient de toute façon jamais exposé l'email en édition (déjà conforme). Deux ajustements :
- **`Classified::updateOwned()`** : `contact_email` retiré de la validation/vue (`editeur/annonces/modifier.blade.php`) — n'était éditable que là, par erreur d'implémentation initiale (§77).
- **`Listing::updateOwned()`** : `email` retiré, **`tier` (gratuite/payante) RÉINTÉGRÉ** — revient sur la limite initiale "implication de facturation hors scope" (§77) : toute modification (y compris `tier`) passe de toute façon par la modération admin avant d'être appliquée (`pending_changes`/`applyPendingChanges()`), donc pas de risque réel à l'inclure. Vue mise à jour avec le même sélecteur radio gratuite/payante que `annuaire/create.blade.php`.

Tests mis à jour en conséquence : les 4 tests `test_submitting_*_emails_the_submitter_an_edit_link` (Classified/Event/News/Listing) vérifient désormais le lien d'inscription (`invitation_token`) plutôt que l'ancien `edit_token`, et `EditorFullEditTest::test_editor_can_edit_their_own_listing_including_category_and_logo` vérifie maintenant un changement de `tier` au passage.

## 81. Bug réel trouvé et corrigé : vignette "Agenda & sorties" de la home affichait un spectacle déjà commencé (20/11/2026, signalé par le client)

Demande client : *"Agenda & sorties doit afficher les agendas et/ou théâtres avec les dates supérieures à la date du jour"*. Confirmé en direct sur `toulouseweb.com` (pas un problème de cache Cloudflare — `cf-cache-status: DYNAMIC` sur la home, ni d'horloge serveur — `date` SSH correct) : la vignette affichait "Obstinées", daté du 03/08/2026, alors qu'on était le 20/11/2026.

**Diagnostic précis** (requête SQL directe en lecture seule sur la base de production, via SSH — autorisée explicitement par le client) : `Event::scopeUpcoming()` (utilisé tel quel par `/agenda`) filtre correctement sur `end_date >= aujourd'hui`, pas de bug là — "Obstinées" (`start_date` 03/08/2026, `end_date` 05/12/2026, un spectacle à résidence longue durée) reste donc légitimement "à venir" au sens de ce scope, puisqu'il est toujours possible d'y assister. Le vrai problème était spécifique à `HomeController::index()` : `orderBy('start_date')` ASC fait remonter en premier le spectacle qui a commencé le PLUS TÔT (donc le plus ancien), avant un événement qui n'a pas encore eu lieu — l'inverse de l'effet "nouveauté" attendu sur une vignette d'accueil.

Corrigé en ajoutant `->where('start_date', '>=', now())` À LA REQUÊTE DE LA HOME UNIQUEMENT (947 événements production satisfont ce filtre au moment du correctif, largement suffisant) — volontairement PAS un changement de `Event::scopeUpcoming()` lui-même, qui doit continuer à inclure les spectacles en cours de résidence sur `/agenda` (une vraie liste parcourable, pas une vignette "quoi de neuf").

**Section "Cinéma à Toulouse"**, vérifiée au passage (même signalement client) : aucun bug — `Movie::whereHas('screenings', fn ($q) => $q->currentlyValid())` (même scope que `CinemaController::index()`) confirmé correct en direct (film affiché "L'Affaire Marie-Claire" : séances du 16/09 au 24/11/2026, bien dans la semaine en cours).

Test de non-régression ajouté (`HomepageTest::test_homepage_agenda_section_excludes_an_already_started_long_running_show`) : un spectacle commencé il y a 3 mois (encore en cours) ne doit plus apparaître sur la home, un événement à venir la semaine prochaine doit, lui, apparaître.

## 82. Scraper d'actualités locales + priorisation sur la home (20/11/2026, demande client)

Demande client : *"sur la homepage, section 'Actualités de Toulouse', prépare et fait un scraping de lejournaltoulousain.fr ou actu.fr/toulouse pour ajouter des news chaque jour car les news ne sont pas à jour. Important : dans cette section par contre, prioriser les news publiés manuellement depuis 'Proposer une actualité' et validés. Donc la section n'affichera que les news supérieures à la date du jour."*

**Choix de source** : `actu.fr` est protégé par un anti-bot Cloudflare (bloque la première requête, y compris `/robots.txt`) — écarté, confirmé en direct. **Le Journal Toulousain** expose un flux RSS officiel déjà filtré sur Toulouse (`https://www.lejournaltoulousain.fr/occitanie/haute-garonne/toulouse/feed/`), bien plus stable qu'un scraping HTML (pas de sélecteur CSS à maintenir face à une refonte du site). Même architecture que `scrape:cinema`/`scrape:events` (`ScraperDriver`/`ScraperRunner`/`ScraperSource`, voir `App\Services\Scraping\News\LeJournalToulousainDriver`), dédup par `external_ref` (l'URL canonique de l'article), déclenché par `php artisan scrape:news` (WebCron quotidien + `Schedule::` local, 05h45 — juste après `scrape:events`).

**Décision client, clarifiée explicitement avant implémentation (2 points ambigus, tranchés via question directe plutôt que devinés)** :
1. *"news supérieures à la date du jour"* ne peut pas signifier une date FUTURE (une actu déjà publiée n'en a jamais) — confirmé qu'il s'agit en fait de **fraîcheur** : la vignette d'accueil (`HomeController::index()`, clé `latestNews`) filtre désormais sur `COALESCE(published_at, created_at) >= maintenant - 24h`, fenêtre glissante cohérente avec un scraping quotidien (la section se cache intégralement si vide, `@if ($latestNews->isNotEmpty())`, jamais de boîte vide).
2. **Contenu scrapé = extrait + lien source, JAMAIS l'article complet republié** — évite le contenu dupliqué (risque SEO) et la republication sans autorisation du travail d'un autre éditeur (risque de droits d'auteur). `excerpt`/`body` reprennent la `<description>` du flux (courte), `<content:encoded>` (corps complet) n'est utilisé QUE pour en extraire la première image — jamais stocké. `website` (champ déjà existant sur `News`, déjà utilisé pour un lien externe) pointe vers l'article source ; `actualites/show.blade.php` met en avant un bloc "Lire l'article complet →" dédié pour une actu scrapée (et masque la ligne générique "Site web" des informations pratiques pour éviter la redondance).

**`source`/`external_ref` ajoutés à `News`** (migration, mêmes colonnes et convention que `events` — `'manual'/'scraped'/'user_submitted'`, `News` n'avait jusqu'ici aucun moyen de distinguer une actu scrapée d'une soumission publique validée autrement que par `submitter_email`). Backfill : toute ligne existante avec `submitter_email` renseigné devient `user_submitted`, le reste garde la valeur par défaut `manual`.

**Priorisation sur la home** : `->orderByRaw("source = 'scraped' asc")` avant le tri par date — une soumission publique validée (`user_submitted`) OU une actu admin (`manual`) passe TOUJOURS avant une actu scrapée, même plus récente. Seul `'scraped'` est exclu de ce tri prioritaire — PAS `'manual'` (voir bug ci-dessous).

**`NewsletterDraftObserver` étendu à `News`** : une actu scrapée (plusieurs par jour) ne doit jamais générer de brouillon individuel (seulement `ScrapingDigestBuilder`, même principe que les événements scrapés, §71) — ⚠️ **bug réel trouvé et corrigé avant déploiement** : la première version du garde-fou testait `$model->source !== 'user_submitted'` (copié tel quel depuis le garde-fou `Event`), ce qui aurait aussi bloqué à tort les actus `source = 'manual'` (saisies admin, valeur par défaut de TOUT le contenu créé avant l'ajout de ce champ) de générer leur brouillon habituel — une vraie régression silencieuse, jamais demandée. Corrigé en testant `$model->source === 'scraped'` à la place (exclusion ciblée, uniquement le nouveau cas).

**Bug de migration réel trouvé et corrigé en lançant les tests** : `scraper_sources.type` est un ENUM — l'élargir pour accueillir `'news'` nécessitait initialement un `DB::statement("ALTER TABLE ... MODIFY ... ENUM(...)")`, syntaxe MySQL pure qui casse l'intégralité de la suite de tests (SQLite en mémoire, voir `phpunit.xml`) : confirmé que SQLite applique réellement la contrainte CHECK générée par `$table->enum()` et ne permet PAS de la modifier via `ALTER TABLE` (capacités volontairement limitées de ce driver). `doctrine/dbal` (requis par `Schema::table()->change()`, l'alternative Laravel idiomate) n'étant pas installé, corrigé via une reconstruction de colonne 100% portable (`addColumn` → copie → `dropColumn` → `renameColumn`, jamais de SQL spécifique à un driver ni de renommage de la TABLE elle-même — la clé étrangère `scraper_runs.source_id` n'est donc jamais perturbée). `type` redevient une simple colonne `string` (la contrainte ENUM/NOT NULL stricte n'a plus lieu d'être, la validation reste faite au niveau applicatif comme pour d'autres colonnes du projet).

Tests dédiés : `ScrapeNewsTest` (6 tests — création avec extrait/image/lien source, dédup par `external_ref`, date illisible ignorée, catégorie manquante lève une erreur explicite, échec réseau n'interrompt pas sans planter, aucun brouillon individuel généré) et 3 nouveaux tests `HomepageTest` (fraîcheur 24h, priorisation `user_submitted`/`manual` avant `scraped`, + 2 tests existants ajustés pour rester dans la fenêtre de fraîcheur).

**⚠️ Mise à jour (23/11/2026)** : cette priorisation par fraîcheur est revenue en discussion deux fois le même jour avant d'être stabilisée — voir §84 pour l'historique complet et la logique finale retenue (3 paliers : manuel/validé récent > scrapé récent > tout le reste trié par fraîcheur, sans jamais exclure ni vider la section).

## 83. Annuaire payant : essai gratuit temporaire + paiement Stripe (24/11/2026, demande client)

Demande client (sélection IDE + message) : *"pour cette partie /annuaire/deposer, mettre en place un paiement par stripe : rendre plus explicite pour le client la différence entre l'établissement gratuit et payant [...]. La raison est que ça commence à avoir beaucoup de gratuit qui va finir par polluer le site avec des images par défaut. Je te laisse me retourner la bonne pratique pour ne pas décourager les utilisateurs."* Puis, après une première recommandation validée par 3 questions ciblées (durée d'essai, tarif, approche) : *"3 mois gratuit, mais autoriser un choix de paiement immédiat aussi et indiquer que le référencement sera boosté."*

### Pourquoi ce modèle (essai gratuit + rétrogradation automatique, pas un paywall ni une facturation différée)

Deux approches étaient envisagées par le client. **Écartée : tout payant par défaut, facturation différée après X mois** — facturer automatiquement plus tard exige une carte enregistrée DÈS l'inscription (Stripe ne peut pas prélever une carte qu'il n'a jamais reçue), ce qui réintroduit exactement la friction à éviter pour un commerçant local peu familier des annuaires en ligne ; de plus le tarif ici est un **forfait unique (100€), pas un abonnement récurrent** — le modèle "essai puis facturation auto" est conçu pour du SaaS récurrent, pas pour ce cas. **Retenue : essai gratuit sans CB, puis rétrogradation automatique** (pattern standard, zéro friction à l'inscription, conversion généralement meilleure qu'un paywall immédiat) : toute nouvelle fiche — gratuite ou payante — profite immédiatement des options complètes (photo, description, galerie, site web, réservation) pendant 3 mois (`Listing::TRIAL_MONTHS`), sans carte bancaire. Si jamais réglée, ces options disparaissent automatiquement de l'affichage public à l'échéance (fiche repassée en version simple), sans jamais supprimer les données en base — un règlement a posteriori les fait réapparaître instantanément. Ça répond directement au problème du client : seules les fiches qui convertissent gardent une présentation soignée dans la durée, les autres redeviennent sobres sans intervention manuelle, sans "polluer" le site de photos pour des fiches jamais payées indéfiniment.

### Mécanique technique

- **`Listing::hasPremiumFeatures()`** remplace `isPaid()` partout où s'affichent les options "payantes" côté public (`annuaire/show.blade.php`, `annuaire/index.blade.php`, JSON-LD LocalBusiness) : vrai si `premium_until` est dans le futur (essai gratuit OU abonnement payant actif — voir rectification du 25/11/2026 ci-dessous). **`isPaid()` reste utilisé tel quel** (jamais remplacé) pour les avantages volontairement réservés au paiement RÉEL et ACTIF, pour garder une vraie incitation au-delà du simple essai : le badge public "Partenaire", la mise en avant homepage (`HomeController::featuredListings`), et le **référencement boosté** (`ListingController::index()`, tri par `CASE WHEN tier = 'paid' AND premium_until > now() THEN 0 ELSE 1 END` — ce tri payantes-d'abord existait déjà avant ce chantier sous la forme `orderByDesc('tier')`, seule la condition d'activité a été ajoutée lors de la rectification annuelle).
- **`premium_until`** (nullable, fixé à `now()->addMonths(3)` à la création de TOUTE nouvelle fiche, `Listing::booted()`) — jamais appliqué rétroactivement aux ~2978 fiches historiques migrées (`NULL` par défaut pour elles, donc `hasPremiumFeatures()` reste strictement égal à `isPaid()` pour tout ce qui existait avant ce chantier). Une fiche payante le prolonge aussi d'1 an à chaque paiement (voir rectification ci-dessous).
- **`paid_at`** rempli automatiquement dès que `tier` passe à `'paid'` la première fois (`Listing::booted()`, évènement `saving`) — que ce soit via le webhook Stripe ou manuellement par un admin (`ListingResource`, ex. virement/chèque reçu hors Stripe) ; jamais recalculé ensuite (date du tout premier paiement, informative).
- **`stripe_checkout_session_id`** / **`trial_reminder_sent_at`** / **`renewal_reminder_sent_at`** / **`stripe_last_processed_session_id`** : support/debug et dédup des rappels/webhooks (voir plus bas et rectification ci-dessous).
- Formulaire public (`annuaire/deposer`) : la section "Contenu de la fiche complète" (photo, description, site web, réservation) est désormais commune aux deux formules — avant ce chantier elle n'était même pas envoyée côté gratuit, maintenant elle est acceptée pour toute formule (l'essai gratuit en dépend). Un encart dédié sous le formulaire explique la différence réelle selon la formule choisie (Alpine `x-show`).
- **Paiement immédiat** (demande client explicite) : si `tier = 'paid'` ET `STRIPE_PAYMENTS_ENABLED=true` ET un email a été renseigné (`edit_token` généré, voir `Listing::booted()`), `ListingController::store()` redirige directement vers Stripe Checkout au lieu du message de confirmation habituel — le règlement n'attend donc plus la validation admin (en cas de refus rare, un remboursement se fait manuellement en un clic depuis le dashboard Stripe). Un bouton de paiement est aussi disponible en permanence depuis l'espace client (`/annuaire/mon-espace/{token}`), qui affiche également le compte à rebours de l'essai/de l'abonnement en cours (voir rectification ci-dessous) — ce bouton reste actif même pour une fiche déjà payante, pour permettre un renouvellement anticipé.
- **Webhook Stripe** (`POST /stripe/webhook`, `App\Http\Controllers\StripeWebhookController`) : seul `checkout.session.completed` est traité, fait passer `tier` à `'paid'` et prolonge `premium_until` (`StripePaymentService::markListingAsPaid()`, idempotent PAR SESSION Stripe — `stripe_last_processed_session_id` — un même webhook renvoyé deux fois par Stripe ne prolonge pas deux fois). Authenticité vérifiée par signature HMAC (`Stripe-Signature` contre `STRIPE_WEBHOOK_SECRET`), route exemptée de CSRF (`bootstrap/app.php`, même principe que `track-click`).
- **Rappel avant expiration** (*"je te laisse la bonne formule d'incitation"*) : `php artisan listings:remind-trial-expiring` (WebCron quotidien) envoie un email (`SubmitterNotifier`, même mécanisme que les autres notifications déposant) 14 jours avant `premium_until`, aux fiches gratuites en essai (`trial_reminder_sent_at`) ET aux fiches payantes dont l'abonnement approche de l'échéance (`renewal_reminder_sent_at`, remis à `null` à chaque renouvellement pour que le rappel puisse se redéclencher l'année suivante).

### Rectification du 25/11/2026 : abonnement ANNUEL, pas un paiement définitif

Demande client : *"rectification : 100€ par an mais pas définitivement."* Le tarif payant (100€) n'achète donc plus les options complètes + le référencement boosté pour toujours, mais pour **1 an** — à renouveler ensuite. Question posée avant implémentation : abonnement Stripe récurrent (carte enregistrée, prélèvement automatique) ou rappel + repaiement manuel chaque année (pas de carte enregistrée) ? **Retenu : rappel + repaiement manuel**, cohérent avec le reste de l'architecture (pas de compte client, pas de carte stockée, voir la décision initiale "essai gratuit sans CB" ci-dessus) et sans la complexité/les frais additionnels d'un abonnement Stripe (gestion des échecs de prélèvement, annulations, etc.).

Mécanique :
- `StripePaymentService::markListingAsPaid()` prolonge `premium_until` d'1 an à chaque paiement confirmé par webhook — à partir de l'échéance ACTUELLE si elle est encore future (renouvellement anticipé : aucun temps payé perdu), sinon à partir d'aujourd'hui (premier paiement, ou renouvellement après expiration).
- **`Listing::isPaid()`** redevient `false` dès que `premium_until` est dépassé, même si `tier` reste `'paid'` en base (`tier` garde la trace qu'il s'agissait d'un payeur — **`Listing::isLapsedPaid()`** permet de distinguer côté espace client "jamais payé" de "payeur à relancer"). `hasPremiumFeatures()` suit `isPaid()`/`isTrialing()` : une fiche payante dont l'abonnement expire sans renouvellement perd donc ses options (photo, description, etc.) et son référencement boosté exactement comme une fiche gratuite dont l'essai expire — sans jamais supprimer les données, un renouvellement les fait réapparaître instantanément.
- Paiement **toujours autorisé**, même pour une fiche déjà payante et active (renouvellement anticipé volontaire) — `ListingPaymentController::checkout()` ne refuse plus un paiement sur ce critère (contrairement à la version initiale du 24/11/2026).
- Espace client (`edit-space.blade.php`) : 4 états distincts affichés — essai gratuit en cours, essai expiré, abonnement payant actif (+ échéance et bouton "Renouveler maintenant"), abonnement payant expiré (+ bouton de réactivation).

### `STRIPE_PAYMENTS_ENABLED` — activé à `false` tant que le client n'a pas son compte Stripe

Demande client explicite : *"met juste une option STRIPE=false pour ne pas bloquer le paiement, le temps que le client créera son compte. On mettra juste à true quand le compte sera prêt. Mais met déjà tout en place."* Tout le code ci-dessus est donc déjà en place et testé, mais **inactif** tant que `STRIPE_PAYMENTS_ENABLED` reste à `false` (défaut, voir `.env.example`) : le bouton de paiement affiche alors un message "paiement en ligne bientôt disponible" et redirige vers l'espace client — rien n'est bloqué, le dépôt/la validation de fiche continue de fonctionner exactement comme avant ce chantier, le règlement manuel après validation reste possible comme toujours.

### Pas-à-pas pour le client — créer le compte Stripe et récupérer les identifiants

1. Créer un compte sur [stripe.com](https://stripe.com) avec l'email professionnel du site.
2. **Activer le compte** (Stripe Dashboard > bannière "Activer les paiements" ou Paramètres > Compte) : renseigner les informations de l'entreprise (SIRET/SIREN, adresse, secteur d'activité), les coordonnées bancaires où Stripe versera les paiements reçus (IBAN), et une pièce d'identité du représentant si demandée. Cette étape est obligatoire pour encaisser de vrais paiements (le compte reste en mode "Test" tant qu'elle n'est pas complétée).
3. **Récupérer les clés API** : Dashboard > Développeurs > Clés API. Deux jeux de clés existent : "Test" (pour essayer sans vrai argent) et "Live" (une fois le compte activé, étape 2) — copier la **clé publiable** (`pk_live_...`) et la **clé secrète** (`sk_live_...`, cliquer sur "Révéler" pour l'afficher) du mode Live. Les transmettre pour être placées dans `STRIPE_KEY` (clé publiable) et `STRIPE_SECRET` (clé secrète) du `.env` de production — jamais dans un dépôt Git, jamais partagées par un canal non sécurisé.
4. **Créer le webhook** : Dashboard > Développeurs > Webhooks > "Ajouter un endpoint". URL de l'endpoint : `https://toulouseweb.com/stripe/webhook`. Événements à écouter : rechercher et cocher uniquement `checkout.session.completed` (pas besoin des autres). Valider, puis ouvrir l'endpoint créé et copier le **"Signing secret"** affiché (commence par `whsec_`) — à placer dans `STRIPE_WEBHOOK_SECRET` du `.env` de production.
5. Une fois les 3 valeurs (`STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`) renseignées dans le `.env` de production, passer `STRIPE_PAYMENTS_ENABLED=true` et relancer `php artisan config:cache` — le paiement en ligne est alors actif.
6. **Vérification recommandée avant d'annoncer la fonctionnalité** : déposer une fiche test en formule payante avec une vraie carte, payer un petit montant réel (ou ajuster temporairement `STRIPE_LISTING_PRICE_CENTS`), confirmer que `tier` passe bien à `paid` dans l'admin après paiement, puis rembourser ce test depuis le Dashboard Stripe (Paiements > sélectionner le paiement > "Rembourser").

### Tests

`tests/Feature/ListingPaymentTest.php` (19 tests, mis à jour le 25/11/2026 pour la rectification annuelle) : essai de 3 mois accordé à la création, expiration effective de l'essai, abonnement payant actif conserve les options, abonnement payant EXPIRÉ les perd (`isLapsedPaid()`), `paid_at` + `premium_until` à +1 an renseignés automatiquement au premier paiement, affichage/masquage réel de la photo sur la fiche publique selon l'essai, rendu des 4 états de l'espace client (essai, essai expiré, actif, expiré) sans erreur, comportement du bouton de paiement activé/désactivé, paiement toujours autorisé sur une fiche déjà payante (renouvellement anticipé), redirection immédiate vers Stripe Checkout depuis le formulaire public, rejet d'une signature de webhook invalide, application effective du webhook (passage à `paid` + prolongation d'1 an), idempotence du webhook rejoué POUR LA MÊME session Stripe, prolongation correcte à partir de l'échéance actuelle sur un renouvellement (session différente).

## 84. Priorisation des actualités sur la home : historique des 3 itérations (20→23/11/2026)

La priorisation "manuel/validé avant scrapé" introduite au §82 a été ajustée deux fois de plus le 23/11/2026, suite à des remarques client successives le même jour — historique complet ici pour que la logique finale (`HomeController::index()`, clé `latestNews`) ne semble pas arbitraire :

1. **Version initiale (§82, 20/11/2026)** : fenêtre stricte `WHERE COALESCE(published_at, created_at) >= now() - 24h`, tri `source = 'scraped' asc` puis date décroissante.
2. **1er retour client (23/11/2026)** : *"il est possible que le jour J, le site Le journal toulousain n'a pas de news, donc par défaut, affiche toujours les 4 derniers news."* Le `WHERE` d'exclusion stricte pouvait laisser la section avec moins de 4 actus, voire vide, un jour sans scraping. **Fix** : retrait du `WHERE`, conservation du seul tri — toujours 4 actus affichées, fraîches ou non.
3. **2e retour client, le même jour** : *"Par contre tu as mis des très anciens news. Ce qui n'est pas bon. [...] Il faut toujours que ça soit les derniers : scraping ou pas confondus."* Un tri `source != 'scraped'` INCONDITIONNEL faisait remonter de très anciennes actus manuelles/legacy (parfois plusieurs mois, contenu historique migré avant ce chantier) devant des actus scrapées bien plus récentes — la priorité "manuel" l'emportait sur la fraîcheur, sans aucune limite de temps. **Fix final** : priorité par source bornée à une fenêtre de 4 jours (*"remettre les scrapings auto sur les 4 derniers jours s'il n'y a pas le jour J"*) via un `CASE` à 3 paliers — voir le docblock de `HomeController::index()` pour le détail — manuel/validé récent (< 4 jours) > scrapé récent (< 4 jours) > tout le reste (plus ancien, scraping ou pas confondus) trié par seule fraîcheur réelle, jamais par source. Au-delà de 4 jours, une actu manuelle ancienne n'a donc plus aucun avantage sur une actu scrapée plus récente.

Tests : `HomepageTest` — `test_homepage_news_falls_back_to_older_articles_when_nothing_recent_exists` (point 2) et `test_homepage_does_not_let_an_old_manual_news_outrank_a_recent_scraped_one` (point 3, régression spécifiquement couverte pour ne pas revenir sur ce bug).

## 85. Scraping des actualités plusieurs fois par jour (29/11/2026, demande client)

**Signalé par le client** : des actualités déjà publiées le 29/11/2026 sur Le Journal Toulousain (source du scraper, voir §82) n'étaient toujours pas visibles sur ToulouseWeb, qui affichait encore le 27/11/2026 — alors que `scrape:news` tourne via `webcron:run`, déclenché une fois par jour (08:00, voir §27). Décalage attendu dans ce cas précis : une actualité publiée côté source juste après le passage quotidien du matin n'apparaît alors sur ToulouseWeb que le lendemain matin au mieux.

Augmenter la fréquence de `webcron:run` tout entier (le README documentait déjà cette possibilité comme "sans risque" pour la plupart des tâches qu'il contient) aurait eu un effet de bord réel sur une tâche précise : `newsletter:send-entity-digest` (§71) fusionne et envoie TOUT contenu encore en brouillon à chaque appel — rejoué plusieurs fois par jour, le digest quotidien unique attendu par le client se fractionnerait en plusieurs envois partiels successifs au lieu d'un seul email complet par jour.

**Solution retenue** : `scrape:news` sort de `webcron:run` et obtient son propre déclencheur HTTP, même principe que la séparation déjà faite pour l'import Tisséo (§70) mais pour une raison de FRÉQUENCE plutôt que de performance — voir docblock de `App\Http\Controllers\WebCronNewsController`, route `/webcron-news/{token}`, secret séparé `WEBCRON_NEWS_SECRET`. À paramétrer dans le manager Infomaniak avec 3 horaires dans la journée (matin/midi/soir) sur la même URL — voir README.md. `webcron:run` reste inchangé pour le reste (sitemap, scraping cinéma/agenda, dédoublonnage, rappels d'essai, digest newsletter), toujours une fois par jour.

Tests : `WebCronNewsTest` (même gabarit que `WebCronTransportTest`, §70) — jeton correct déclenche bien `scrape:news` et renvoie 200, jeton invalide/absent 404, route interdite dans `robots.txt`.

## 86. Tri par défaut de /agenda : date de fin la plus proche en premier (01/12/2026, demande client)

**Demande client** : sur `/agenda`, trier par défaut par date de FIN la plus proche en premier, pas par date de début (`EventController::renderIndex()`, auparavant `orderBy('start_date')`).

**Implémentation** : `orderByRaw('COALESCE(end_date, start_date) ASC')`. `end_date` est nullable (événement d'un seul jour, voir `Event::scopeUpcoming()`, §antérieur) — sans `COALESCE`, ces lignes remonteraient en tête de liste (`NULL` traité comme la plus petite valeur en `ASC` côté MySQL) au lieu d'être triées sur leur `start_date`.

Tests : `AgendaFrontRedesignTest::test_events_are_ordered_by_closest_end_date_first()` — un événement commencé plus tôt mais qui finit plus tard doit passer après un événement commencé plus tard mais qui finit plus tôt ; un événement sans `end_date` se trie sur sa `start_date`.

## 87. Suite de l'audit du 26/11/2026 : perf + attractivité (02/12/2026)

Suite des quick wins de l'audit SEO/performance/attractivité (le volet SEO — champ mort `structured_data`, JSON-LD annonces, suppression de `welcome.blade.php` — avait déjà été traité, voir commit `74cd6fd`). Restait : OG image (bloqué sur un visuel à fournir par le client, pas du code), et les 3 points ci-dessous.

**Perf — `SiteSetting::current()` mis en cache** : cette ligne unique était relue à chaque requête (≥4 fois/page : 3x dans `SeoResolverService`, 1x dans `app.blade.php`) alors qu'elle ne change qu'au rythme d'une sauvegarde admin. `Cache::rememberForever()`, invalidé via `booted()` (`saved`/`deleted`) pour ne jamais servir une valeur périmée après une sauvegarde dans `App\Filament\Pages\SiteSettings`. Test : `SiteSettingsTest::test_current_is_cached_but_invalidated_on_save()`.

**Attractivité — carte sur les fiches annuaire** : `listings.lat/lng` existait déjà en base (utilisé uniquement dans le JSON-LD `geo`) mais n'était jamais affiché visuellement. Ajout d'une carte OpenStreetMap (Leaflet, tuiles gratuites, aucune clé API) sur `annuaire/show.blade.php`, affichée uniquement quand les coordonnées existent (`[data-listing-map]`, initialisé par `resources/js/listing-map.js`). Dépendance `leaflet` ajoutée au `package.json`.

**Attractivité — boutons de partage social** : aucune fiche n'en avait. Composant `<x-ui.share-buttons :title="…">` (WhatsApp/Facebook/email, simples liens `wa.me`/`facebook.com/sharer`/`mailto`, sans JavaScript) posé sur les 4 pages de fiche publiques : annonces, agenda, actualités, annuaire.

Tests : `EngagementQuickWinsTest` (boutons de partage sur les 4 types de fiche, présence/absence de la carte selon les coordonnées).

## 88. Bug réel : toutes les images annuaire remplacées par l'image par défaut (02/12/2026)

**Signalé par le client** : *"toute les images des annuaires sont devenus les images par défaut avec la coccinelle"*.

**Cause** : la rectification du 25/11/2026 (`add_annual_renewal_fields_to_listings_table`, §83) a rendu `Listing::isPaid()`/`hasPremiumFeatures()` strictement dépendants de `premium_until` dans le futur — `tier = 'paid'` seul ne suffit plus. Mais la migration du 24/11/2026 (`add_stripe_payment_fields_to_listings_table`) avait volontairement laissé `premium_until` à `NULL` pour **toutes** les fiches déjà existantes ("aucun essai rétroactif"), y compris les fiches migrées avec `tier = 'paid'` (vrais clients payants de l'ancien site, `t_article.payant = 1`, voir `MigrateListings::handle()`). Résultat : dès le déploiement de la rectification, chaque fiche historiquement payante s'est retrouvée traitée comme un abonnement déjà expiré (`isLapsedPaid()` = true), perdant instantanément photo/description/galerie/site web/réservation — sans qu'aucun paiement ou renouvellement n'ait jamais pu se produire entre-temps pour les en sortir.

**Correctif** : migration de données `2026_12_02_100000_backfill_premium_until_for_legacy_paid_listings` — offre à ces fiches une vraie première échéance annuelle (`premium_until = now()->addYear()`), exactement ce qu'aurait fait un admin passant manuellement `tier` à `paid` via `ListingResource`. N'affecte que les fiches `tier = 'paid'` dont `premium_until` est encore `NULL` ; s'exécute automatiquement au prochain déploiement (`artisan migrate --force`), aucune action manuelle requise côté client.

Test : `ListingPaymentTest::test_a_legacy_paid_listing_with_no_premium_until_is_repaired_by_the_backfill_migration()` — reproduit l'état réel en base (`Listing::withoutEvents()`, sinon le hook de création masquerait le bug en fixant lui-même `premium_until`) puis vérifie que la migration répare la fiche.

## 89. Redimensionnement systématique des images uploadées (02/12/2026, chantier de l'audit du 26/11/2026)

Avant ce chantier, chaque photo uploadée (logo/galerie annuaire, photos annonces, via `Spatie\MediaLibrary`) était servie **telle quelle** : taille et poids d'origine (souvent plusieurs Mo pour une photo de téléphone), qu'elle soit affichée en toute petite vignette de liste ou en grand sur la fiche détaillée — jamais de redimensionnement ni de format optimisé.

**`App\Models\Concerns\HasOptimizedMediaConversions`** (trait appliqué à `Listing` et `Classified`, les deux seuls modèles `InteractsWithMedia`) déclare 2 conversions, générées automatiquement à l'upload :
- **`card`** : vignettes (grilles de fiches `x-ui.card`, fiches associées) — recadrée 4/3 (`Fit::Crop`, 640×480).
- **`display`** : fiche détaillée/galerie plein écran/JSON-LD/sitemap — redimensionnée SANS recadrage (`Fit::Max`, 1600×1600, l'image entière reste visible), mais jamais la résolution brute d'upload.

Les deux au format **WebP** (poids très inférieur à un JPEG à qualité visuelle égale), via GD (confirmée présente en local et en production, voir `ImageSanitizer`, §26-27) — aucune dépendance supplémentaire. Conflit de nom résolu explicitement entre le trait et `Spatie\MediaLibrary\InteractsWithMedia` (qui déclare déjà un `registerMediaConversions()` vide) via la syntaxe PHP `insteadof` dans la clause `use` des deux modèles.

**Traitement asynchrone sans infrastructure supplémentaire** : les conversions sont mises en file par défaut (`queue_conversions_by_default`, config package) — exactement le mécanisme déjà en place pour les autres tâches différées du projet (`queue:work --stop-when-empty`, planifié chaque minute, voir §14/§27), qui anticipait déjà explicitement ce cas d'usage ("traitement d'image"). Aucun worker permanent, aucune configuration supplémentaire requise sur l'hébergement mutualisé.

Toutes les vues publiques utilisant ces images ont été mises à jour pour consommer la conversion adaptée plutôt que l'original (`getFirstMediaUrl('logo', 'card')`, `$photo->getUrl('display')`, etc.) : `annuaire/index.blade.php`, `annuaire/show.blade.php` (hero, galerie/lightbox, fiches associées, JSON-LD), `annonces/index.blade.php`, `annonces/show.blade.php` (galerie, JSON-LD, annonces similaires), `home.blade.php` (widgets annuaire/annonces), `GenerateSitemap.php` (`<image:image>`).

**Backfill des images déjà en ligne** : les conversions ne se génèrent qu'à l'upload (création/modification d'un média) — les photos déjà présentes en production avant ce déploiement n'en ont pas automatiquement. Commande native du package, à lancer **une seule fois** en SSH après ce déploiement :
```
php artisan media-library:regenerate --queue-all --force
```
`--queue-all` : met chaque régénération en file plutôt que de tout traiter en une seule exécution CLI (évite tout risque de dépassement mémoire/temps sur l'hébergement mutualisé, voir §26) — le `queue:work` déjà planifié absorbe la charge progressivement, quelques médias par minute. `--force` : requis car `APP_ENV=production` bloque la commande par défaut (demande de confirmation impossible en non-interactif).

Tests : `OptimizedMediaConversionsTest` (conversions `card`/`display` générées en WebP pour `Listing` logo/galerie et `Classified` photos, URLs effectivement différentes de l'original, fiche annuaire affiche bien la conversion `card` pour ses vignettes de galerie) ; `ListingPaymentTest`/`PublicFormsAndNewsTest` mis à jour (les anciennes assertions vérifiaient la présence de l'URL ORIGINALE, qui n'apparaît plus nulle part désormais).

## 90. Flux RSS de syndication (actualités/agenda/annonces, 03/12/2026, 2e chantier de l'audit du 26/11/2026)

Demande client : offrir un moyen standard pour un agrégateur/lecteur de flux externe de suivre le contenu de ToulouseWeb, choisi parmi 4 options proposées (avec le redimensionnement d'images, §89). Périmètre volontairement limité aux 3 contenus réellement "flux" du site — **actualités, agenda, annonces** — à l'exclusion de l'annuaire (`Listing`, fiches pérennes consultées à la demande, pas un flux d'actualité) et du cinéma (déjà couvert par sitemap/JSON-LD).

**`App\Console\Commands\GenerateFeeds` (`feed:generate`)** régénère 3 fichiers RSS 2.0 **statiques** (`public/actualites.xml`, `agenda.xml`, `annonces.xml`), exactement la même architecture que `sitemap:generate` (§13/§24) et pour la même raison : éviter qu'un scraping externe répété (lecteur de flux qui repasse toutes les X minutes) ne déclenche une requête DB à chaque fois, sur un hébergement mutualisé sans cache applicatif.

Contenu de chaque flux (limité à 50 items, les plus récents) :
- **`actualites.xml`** : `News::published()`, triées par `published_at` décroissant — titre, lien, `excerpt` en description, `<enclosure>` si image.
- **`agenda.xml`** : `Event::published()->upcoming()` (même filtre que `/agenda`, voir `Event::scopeUpcoming()`) — un événement passé ne doit jamais apparaître dans un flux "à venir".
- **`annonces.xml`** : `Classified` publiées et non expirées (même filtre inline que `ClassifiedController::renderIndex()`).

**Régénération à deux niveaux, même principe que le sitemap** :
1. **Immédiate** (`App\Jobs\RegenerateFeeds` + `App\Observers\RegeneratesFeedsObserver`, observés sur `News`/`Event`/`Classified` via `AppServiceProvider::FEED_MODELS`) — dispatché en file à chaque sauvegarde/suppression/restauration admin, `ShouldBeUnique` (même déduplication que `RegenerateSitemap`, voir §24).
2. **Filet de sécurité périodique** — `feed:generate` appelé directement par `RunWebCron` (quotidien, couvre agenda/annonces) ET par `WebCronNewsController` juste après `scrape:news` (plusieurs fois/jour, pour que `actualites.xml` reste aussi frais que le scraping d'actualités lui-même, voir §82).

Liens `<link rel="alternate" type="application/rss+xml">` ajoutés dans le `<head>` des 3 pages d'index correspondantes (`actualites/index.blade.php`, `agenda/index.blade.php`, `annonces/index.blade.php`) — autodécouverte par les navigateurs/lecteurs de flux.

URLs toujours générées via `route()`/`url()` — protégées par `URL::forceRootUrl()` (déjà en place globalement, voir §27/bug du 15/09/2026) contre un Host de requête falsifié, vérifié explicitement dans `WebCronTest` pour les 3 flux en plus du sitemap.

`public/*.xml` générés (`sitemap.xml`, `actualites.xml`, `agenda.xml`, `annonces.xml`) jamais commités (`.gitignore`) — absents en premier démarrage local tant que `feed:generate`/`sitemap:generate` n'a pas tourné au moins une fois.

Tests : `GenerateFeedsTest` (contenu de chaque flux, filtre publié/à venir/non expiré, `<enclosure>` sur image, dispatch du job de régénération) ; `WebCronNewsTest`/`WebCronTest` étendus (régénération déclenchée par les deux WebCrons, protection Host falsifié).

## 91. PWA — installable, page hors-ligne (03/12/2026, 3e chantier de l'audit du 26/11/2026)

Périmètre volontairement **minimal** : rendre le site installable (condition Lighthouse : un manifest + un service worker avec un handler `fetch`) et remplacer l'erreur navigateur par défaut par une page hors-ligne présentable — **PAS** de cache offline du contenu (actualités/agenda/annonces changent plusieurs fois par jour, voir §82/§90 : un cache agressif servirait du contenu périmé).

- **`public/manifest.json`** (fichier statique, committé — contrairement à `sitemap.xml`/`actualites.xml`/etc., son contenu ne dépend jamais de la base) : nom/icônes/couleur de thème (`#a63f23`, le brand-600 existant). Icônes `192×192`/`512×512` générées par upscaling GD depuis `public/branding/toulouseweb-icon.png` (seule source disponible, 180×180) — qualité suffisante pour une icône d'app, pas de nouveau visuel fourni par le client nécessaire ici (contrairement à l'image OG bannière, §13/§24, toujours en attente).
- **`public/sw.js`** : à l'installation, met en cache UNIQUEMENT les fichiers statiques (manifest, icônes, `offline.html`). Au fetch, intercepte SEULEMENT les navigations HTML (`event.request.mode === 'navigate'`) en `network-first` — réseau d'abord, bascule sur `offline.html` en cache SEULEMENT si le réseau échoue. Toute requête non-navigation (API, assets Vite...) n'est pas interceptée du tout, laissée au comportement réseau normal.
- **`resources/js/pwa-register.js`** (importé par `app.js`) : enregistre le service worker, sans effet si non supporté.
- **Balises `<head>`** ajoutées dans `components/layouts/app.blade.php` : `<link rel="manifest">`, `theme-color`, `apple-mobile-web-app-*`, icône Apple dédiée 192×192.

Tests (`PwaTest`) : fichiers lus directement via `public_path()` (comme `robots.txt`/`sitemap.xml`) plutôt que `$this->get()` — un test HTTP classique route tout vers le noyau Laravel et renverrait un faux 404 pour un vrai fichier statique de `public/`, jamais servi par un vrai serveur web pendant les tests.

## 92. Recherche unifiée + alertes email (03/12/2026, 4e chantier de l'audit du 26/11/2026)

Jusqu'ici, chaque section (`/annuaire`, `/agenda`, `/actualites`, `/annonces`) n'offrait qu'un `?q=` LOCAL à son propre contenu, sans aucun moyen de chercher sur TOUT le site en une fois. La balise JSON-LD `WebSite`/`SearchAction` (§24) ciblait d'ailleurs l'annuaire comme simple repli "représentatif" faute de mieux — elle pointe désormais vers la vraie recherche unifiée.

- **`App\Services\Search\UnifiedSearchService`** : recherche sur le **titre uniquement** (jamais le corps/la description), exactement le même comportement que les 4 `?q=` existants — cohérence délibérée plutôt qu'une recherche plein texte plus puissante mais incohérente avec le reste du site. Interroge `News::published()`, `Event::published()->upcoming()`, `Listing::published()`, `Classified` publiées et non expirées ; fusionne et trie par date décroissante. Accepte un `publishedAfter` optionnel — réutilisé tel quel par la recherche en direct (`null`) ET par les alertes (borne = dernière vérification).
- **`App\Http\Controllers\SearchController`** (`/recherche`) : résultats en direct (requêtes `LIKE` simples, pas de cache — volume modeste, cohérent avec les `?q=` existants, déjà sans cache). Pas de `robots: noindex` : même convention que les `?q=` de chaque section, le canonical par défaut (`url()->current()`, sans query string) auto-canonicalise déjà toute variante `?q=...` vers `/recherche` nu (ajouté à `sitemap.xml`).
- **Alertes email** (`App\Models\SearchAlert`) : même principe qu'`App\Models\NewsletterSubscriber` (§36) — un simple email + la requête recherchée, PAS de compte, désinscription à un clic (`unsubscribe_token`). `App\Console\Commands\SendSearchAlerts` (`search-alerts:send`, appelée quotidiennement par `RunWebCron`, même emplacement que `newsletter:send-entity-digest`) envoie **un seul digest par jour par alerte** (jamais un email par contenu correspondant — même raisonnement que `EntityDigestSender`), contenant uniquement ce qui a été publié depuis `last_checked_at` (mis à jour à CHAQUE passage, même sans correspondance — c'est une date de dernière VÉRIFICATION, pas de dernier ENVOI, voir migration).
- **Coupe-circuit `SEARCH_ALERTS_SENDING_ENABLED`** (config/services.php, défaut `false`) : même garde-fou que `NEWSLETTER_SENDING_ENABLED` (§36, "n'envoie à personne d'autre que moi avant mon GO") — un nouvel envoi automatique ne doit pas partir sans confirmation explicite du client, même si rien n'est agrégé en brouillon ici (contrairement au digest newsletter, il n'y a rien à valider manuellement : juste à autoriser l'envoi).
- Icône recherche ajoutée à la navigation (desktop + mobile), voir `components/site/header.blade.php`.

⚠️ Activation en production (quand le client donnera son "GO", même processus que §36) : ajouter `SEARCH_ALERTS_SENDING_ENABLED=true` au `.env` de production (jamais touché par le déploiement rsync, modification manuelle requise).

Tests (`SearchTest`) : résultats cross-type, exclusion brouillon/passé/expiré, formulaire d'alerte (création, anti-doublon, réactivation, honeypot), désinscription, commande d'envoi (ne remonte que le contenu nouveau depuis la dernière vérification, coupe-circuit respecté, alertes désinscrites ignorées).

## 93. Favoris/liste de suivi (03/12/2026, 5e/5, chantier de l'audit du 26/11/2026)

Dernier des 5 chantiers d'optimisation proposés le 26/11/2026. Contrairement aux alertes de recherche (§92, volontairement sans compte), le client a explicitement demandé **un vrai compte utilisateur** (inscription/connexion) pour les favoris plutôt qu'une solution par email+lien.

**Décision clé : réutiliser le compte `App\Models\Editor` existant plutôt que créer un second système de comptes.** Un compte éditeur est DÉJÀ un vrai compte utilisateur public (email + mot de passe, inscription libre-service depuis le 17/11/2026 via `/mon-compte/inscription`, connexion, mot de passe oublié — voir `EditorAuthController`) : jusqu'ici pensé pour qu'un déposant gère SES PROPRES publications (`Editor::listings()`/`events()`/etc.), les favoris étendent le MÊME compte à du contenu appartenant à d'autres. Construire un second système de comptes en parallèle aurait dupliqué toute l'authentification (inscription, connexion, session, mot de passe oublié) pour aucun bénéfice réel.

- **`favorites`** (migration `create_favorites_table`) : polymorphe (`favoritable_type`/`favoritable_id`), contrainte unique `(editor_id, favoritable_type, favoritable_id)` — empêche tout doublon au niveau base, pas seulement applicatif.
- **`favoriteType()`** ajouté à `Listing`/`Event`/`News`/`Classified` (même clé courte que `UnifiedSearchService::TYPES`, ex. `'listing'`) — le type accepté en requête HTTP (`FavoriteController::MODELS`) est TOUJOURS cette clé courte, jamais le nom de classe Eloquent brut (qu'un visiteur pourrait sinon manipuler pour cibler un modèle arbitraire).
- **`Editor::favorites()`** (relation) + **`Editor::hasFavorited(Model $model)`** — utilisé par `<x-ui.favorite-button>` pour savoir si le cœur doit être affiché plein.
- **`App\Http\Controllers\FavoriteController`** — `toggle()` (POST, bascule ajout/retrait, throttle 30/min) et `index()` (`/mon-compte/favoris`, liste normalisée façon résultats de recherche — réutilise `UnifiedSearchService::TYPES` pour l'étiquette — en ignorant silencieusement un favori dont le contenu a été supprimé entre-temps). Les deux routes sont dans le groupe `auth:editor` existant (jamais accessibles sans connexion).
- **`<x-ui.favorite-button :model="$listing">`** — bouton cœur (plein si déjà favori) pour un éditeur connecté ; lien "Se connecter pour ajouter aux favoris" sinon. Ajouté aux 4 pages fiche (`annuaire/show.blade.php`, `agenda/show.blade.php`, `actualites/show.blade.php`, `annonces/show.blade.php`), à côté du bouton de partage existant. Entrée "Mes favoris" ajoutée au menu "Mon compte" (desktop + mobile, `components/site/header.blade.php`).

Tests (`FavoriteTest`) : un invité ne peut pas basculer un favori (redirigé vers la connexion), bascule ajout/retrait, favoris cloisonnés par compte (le favori d'un éditeur n'est jamais visible/actif pour un autre), les 4 types de contenu favorisables, page "Mes favoris" (affiche le contenu, ignore silencieusement un favori orphelin), état visuel du bouton (plein/vide) selon le compte connecté.

## 94. Retours client post-livraison des 5 chantiers (04/12/2026) : entête surchargée, PWA sans bouton, menu mobile trop long

Trois retours après mise en place des §90-93, tous liés à la même entête devenue plus dense :

- **"Je ne vois pas la loupe ni le menu compte" (desktop)** : l'ajout de l'icône recherche (§92) et du bouton "Mon compte"/"Se connecter" (demande du 17/11/2026) APRÈS que le menu compact ait déjà été mesuré pour tenir *tout juste* à 1200px (voir docblock historique du `<nav>`, `components/site/header.blade.php`) a repoussé ces deux blocs hors du cadre visible à cette largeur, sans aucun moyen de les atteindre — régression non détectée faute de nouvelle mesure réelle (Playwright) après ces deux ajouts. Corrigé par :
  - "Mon compte"/"Se connecter" passe en icône seule (sans texte ni chevron) entre 1200 et 1536px, texte complet au-delà — même pattern de repli que "Publier" (`2xl:hidden`/`hidden 2xl:inline`) déjà en place.
  - Une première tentative regroupait `<nav>` + "Publier" + loupe + compte dans un seul conteneur `overflow-x-auto`, comme filet de sécurité en cas de manque de place malgré la compaction ci-dessus. **Retirée le jour même** (retour client : "les dropdowns du menu Publier ont sauté") : poser `overflow-x: auto` sans préciser `overflow-y` fait calculer ce dernier à `auto` également (règle CSS standard, pas une bizarrerie Tailwind) — ce conteneur tronquait donc tout sous-menu en `position: absolute` (Annuaire/Cinéma/Publier/Compte, tous dépassent la hauteur de la barre via `top-full`), un bug bien pire que celui qu'on cherchait à éviter. Seule la compaction de "Mon compte" en icône est conservée ; en cas de manque de place résiduel à exactement 1200px, seul recours restant : élargir légèrement `--breakpoint-nav` si un nouveau retour client le confirme.
- **"Pas de bouton installer le PWA (mobile)"** : §91 rendait le site installable (manifest + service worker) mais ne proposait aucune UI pour déclencher l'installation — Chrome ne l'affiche que via une icône discrète de la barre d'adresse, et iOS Safari ne propose RIEN d'automatique. Ajout d'un bandeau `<x-ui.pwa-install-banner>` (bas d'écran, fermeture mémorisée en `localStorage`) piloté par `Alpine.data('pwaInstallBanner', ...)` dans `pwa-register.js` : capture `beforeinstallprompt` (Chrome Android/desktop) pour déclencher `prompt()` au clic sur "Installer" ; sur iOS (détecté par user-agent, pas d'évènement `beforeinstallprompt` possible), affiche à la place l'instruction manuelle "Partager > Sur l'écran d'accueil". Ne s'affiche jamais si déjà installé (`display-mode: standalone`).
- **"Menu mobile trop long, entrées du bas inaccessibles"** : le panneau mobile (`<nav x-show="mobileOpen">`) grandissait sans limite avec l'ajout des entrées recherche/favoris/compte, à l'intérieur d'une entête `sticky` (pas `fixed`) — un panneau plus haut que le viewport restant pousse le reste de la page sans garantir que l'utilisateur comprenne qu'il doit scroller la page entière pour atteindre le bas du menu. Le panneau est désormais borné (`max-h-[calc(100vh-4rem)]`, 4rem = hauteur de l'entête) et défilable lui-même (`overflow-y-auto overscroll-contain`) : toutes les entrées restent atteignables par un scroll interne au menu, sans dépendre du scroll de la page.

⚠️ Correctifs faits à l'aveugle côté rendu réel (pas de navigateur disponible dans cet environnement pour une vérification Playwright comme lors de la mesure initiale à 1200px) — à valider visuellement en conditions réelles (desktop ~1200-1280px, mobile Chrome/Safari) avant de considérer ce retour clos.

## 95. Bug réel découvert en testant le paiement Stripe avec de vraies clés sandbox (04/12/2026)

Le client a fourni ses clés API Stripe en mode Test (`pk_test_.../sk_test_...`) dans le `.env` local pour une vérification complète du chantier §83 avant son activation en production.

**Deux problèmes trouvés, aucun des deux visible via `tests/Feature/ListingPaymentTest.php`** (cette suite mocke entièrement `StripePaymentService`, voir son docblock — elle ne fait donc JAMAIS un vrai appel réseau vers l'API Stripe) :

1. **Noms de variables d'environnement** : le client avait renseigné `STRIPE_PUBLIC_KEY`/`STRIPE_SECRET_KEY`, mais `config/services.php` lit `STRIPE_KEY`/`STRIPE_SECRET` (voir §83) — sans rapport d'erreur visible (les clés Stripe du service restaient simplement `null`), corrigé dans le `.env` local.
2. **Bug réel, confirmé par un vrai appel à l'API Stripe sandbox** (`StripePaymentService::createCheckoutSessionUrl()` appelé directement en dehors du framework de test, avec une fiche réelle créée puis supprimée) : Stripe a retiré le paramètre `payment_method_types` de la création de Checkout Session (changelog Stripe du 30/09/2026, "endive") — l'API renvoie désormais une erreur `InvalidRequestException` à chaque tentative. **Tout paiement en ligne aurait donc échoué en production dès l'activation de `STRIPE_PAYMENTS_ENABLED=true`**, sans qu'aucun test existant ne puisse le détecter. Remplacé par son successeur direct recommandé par le message d'erreur Stripe : `allowed_payment_method_types`.

**Vérifications réelles effectuées (pas via PHPUnit, aucun navigateur disponible dans cet environnement)** :
- Appel direct à `StripePaymentService::createCheckoutSessionUrl()` avec les vraies clés test → session Stripe Checkout réellement créée (`cs_test_...`), URL `https://checkout.stripe.com/...` valide retournée, confirmant que les clés et le paramètre corrigé fonctionnent avec la véritable API Stripe.
- `php artisan serve` lancé localement + requête HTTP signée (HMAC `Stripe-Signature`, même format que Stripe) envoyée à `POST /stripe/webhook` en conditions réelles (pas le client de test Laravel) : signature acceptée, fiche passée à `tier = 'paid'`, `premium_until` prolongé d'1 an, rejouer le même webhook ne prolonge pas une seconde fois (idempotence confirmée en conditions réelles).
- Suite `ListingPaymentTest` (21 tests) toujours verte après le correctif.

Aucune donnée de test n'a été laissée en base (fiches de test créées puis supprimées par les scripts de vérification eux-mêmes). Reste à vérifier manuellement par le client (hors de portée de cet environnement) : un paiement complet via une vraie carte de test Stripe (ex. `4242 4242 4242 4242`) dans un navigateur réel, pour confirmer visuellement la page Stripe Checkout hébergée et le retour sur `/annuaire/mon-espace/{token}`.

## 96. 3e bug réel trouvé en testant le paiement en conditions réelles : 404 au lieu de Stripe (04/12/2026)

**Signalé par le client**, qui testait en production (pas en local) : après soumission du formulaire `/annuaire/deposer` en formule payante, redirection vers `.../paiement` avec un **404** au lieu d'arriver sur Stripe Checkout.

**Cause** : `ListingController::store()` (voir §83, "paiement immédiat") faisait `redirect()->route('annuaire.listings.checkout', $listing->edit_token)` — mais cette route n'accepte QUE `POST` (voir `routes/web.php`). Une redirection HTTP est TOUJOURS suivie en `GET` par le navigateur, quelle que soit la méthode de la requête d'origine : visiter cette route en `GET` renvoie un 404 (confirmé empiriquement en local, `curl` sur cette route en `GET` — pas un 405, Laravel traduit ce cas précis en 404 dans cette configuration). Résultat : **tout dépôt de fiche payante avec paiement immédiat échouait systématiquement** dès que `STRIPE_PAYMENTS_ENABLED=true`, pour 100% des visiteurs, pas seulement certains navigateurs/configurations — contrairement aux deux bugs du §95.

**Non détecté par `ListingPaymentTest`** (`test_submitting_the_public_form_with_paid_tier_redirects_straight_to_checkout_when_stripe_is_enabled`) pour la même raison structurelle que les bugs précédents : le test comparait l'en-tête `Location` de la redirection à l'URL de la route `annuaire.listings.checkout` SANS jamais la suivre réellement — il ne pouvait donc pas voir que visiter cette URL produit un 404.

**Correctif** : `ListingController::store()` appelle désormais directement `StripePaymentService::createCheckoutSessionUrl()` (même logique et mêmes messages de repli que `ListingPaymentController::checkout()`) puis `redirect()->away($url)` — droit vers Stripe, sans passer par une route POST-only en GET. Test mis à jour pour mocker `StripePaymentService` et vérifier la VRAIE destination finale (l'URL Stripe retournée), pas seulement l'en-tête intermédiaire.

Aucune action cliente requise au-delà du déploiement de ce correctif — mais ce 3e bug de suite trouvé uniquement en testant en conditions réelles (jamais par la suite PHPUnit existante, qui mocke `StripePaymentService` presque partout) confirme qu'un passage manuel complet du parcours de paiement en conditions réelles (navigateur réel, carte de test Stripe) reste indispensable avant d'annoncer la fonctionnalité au client final (voir recommandation de fin de §95).

## 97. Flux RSS cassés en production par `short_open_tag` (06-07/12/2026)

**Signalé indirectement** : le client a remonté un message Stripe "paiement momentanément indisponible" (voir §96) ; en vérifiant `storage/logs/laravel.log` par SSH (lecture seule, autorisation explicite du client), deux incidents distincts sont apparus dans les mêmes logs — voir aussi le paragraphe suivant sur l'incident base de données, sans rapport avec celui-ci.

**Cause** : `resources/views/feeds/rss.blade.php` contient en ligne 2 une déclaration XML littérale `<?xml version="1.0" encoding="UTF-8"?>`. Sur le serveur de production Infomaniak, `short_open_tag` vaut **`On`** dans le `php.ini` (réglage de l'hébergeur, hors de notre contrôle) — PHP interprète donc `<?xml` comme une balise d'ouverture courte, puis échoue à parser `version="1.0"` comme du code PHP (`ParseError: syntax error, unexpected identifier "version"`). Résultat : **`feed:generate` plante à chaque exécution** (déclenché par le WebCron toutes les ~X minutes, voir `RunWebCron`/`WebCronNewsController`), empêchant la régénération des flux RSS actualités/agenda/annonces.

**Jamais détecté en local/CI** : `short_open_tag` vaut `Off` par défaut dans la plupart des environnements (dont XAMPP local et le job GitHub Actions) — la suite de tests (`GenerateFeedsTest`) rend la vue sans jamais rencontrer ce piège, 4e bug de suite (après les 3 du §95/§96) invisible en local/CI mais garanti à 100% en production, cette fois à cause d'un réglage `php.ini` différent plutôt que d'une API externe.

**Correctif** : la déclaration XML est désormais émise via une expression Blade (`{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}`) plutôt qu'en texte littéral — elle se retrouve ainsi à l'intérieur d'une chaîne PHP dans le fichier compilé, jamais sous forme de `<?` brut suivi de texte non-PHP, donc insensible à `short_open_tag`. Suite `GenerateFeedsTest` toujours verte (7 tests) après correctif ; suite complète (790 tests) revérifiée en entier.

**Incident sans rapport, trouvé dans les mêmes logs** : rafales récurrentes d'erreurs `SQLSTATE[HY000] [2002] Cannot assign requested address` (connexion MySQL, `Connector.php:67`) — symptôme réseau/socket côté hébergement (épuisement de ports éphémères probable), pas un bug applicatif. Observé par rafales de quelques minutes à plusieurs reprises (20/09, 26/10, 04/12 ×2, 05/12, 06/12 — encore actif au moment de la vérification). Explique le message Stripe "indisponible" du client : une requête tombant dans une de ces rafales perd l'accès DB (session + création de session Stripe) et affiche le message de repli. Recommandation : ticket support Infomaniak avec ces horodatages, rien à corriger côté code.

## 98. reCAPTCHA désactivé en prod + 2 bugs Stripe LIVE supplémentaires (07/12/2026, autorisation client explicite de tester/corriger directement en prod par SSH)

**reCAPTCHA désactivé** : `RECAPTCHA_SITE_KEY`/`RECAPTCHA_SECRET_KEY` étaient réduits à de simples commentaires vides (`# RECAPTCHA_SITE_KEY`, sans aucune valeur) dans le `.env` de production — protection anti-bot totalement désactivée (silencieusement : `App\Rules\Recaptcha::rules()` n'ajoute `required` que si `secret_key` est configuré, voir son docblock, donc aucune erreur visible, juste aucune vérification). Restauré avec les mêmes clés que le `.env` local (vérifiées authentiques : un appel réel à `siteverify` avec un jeton bidon renvoie `invalid-input-response`, pas `invalid-input-secret`/`invalid-keys`, donc Google reconnaît bien la clé secrète). `config:cache` reconstruit ; vérifié en direct sur le serveur : site_key correctement servie sur la page d'accueil ET sur `/annuaire/deposer`, champ à nouveau `required`, appel réseau réel vers Google fonctionnel depuis le serveur de production. Point résiduel non vérifiable sans navigateur réel : l'enregistrement du domaine `toulouseweb.com` pour cette site_key dans la console Google reCAPTCHA (hors de portée sans les identifiants Google du client) — si le blocage "recaptcha token obligatoire" revient après cette restauration, c'est la prochaine piste à vérifier.

**2 bugs Stripe supplémentaires, trouvés uniquement en testant avec le compte LIVE réel** (aucun des deux présent en sandbox, donc jamais vu malgré les tests du §95) :
1. `allowed_payment_method_types` (le correctif du §95) est rejeté avec *"cannot be used with Managed Payments"* — ce compte Stripe LIVE a "Managed Payments" actif par défaut (fonctionnalité récente, absente du compte sandbox utilisé en test). Retiré entièrement : Stripe détermine seul les méthodes de paiement actives sur le compte.
2. Une fois ce premier point retiré, nouvelle erreur : *"Product tax code is required for Managed Payments"*. Le produit vendu ici (fiche annuaire payante, forfait annuel à prix fixe) n'a pas de code fiscal catalogué. Corrigé en désactivant Managed Payments pour CETTE session précise (`'managed_payments' => ['enabled' => false]`), évitant d'avoir à classer un code fiscal pour un simple forfait fixe, sans rien changer d'autre au paiement.

**Méthode de test** (sécurisée, sans toucher aux données réelles ni aux clients) : fiche `Listing` jetable créée directement en base de production (titre explicite "A SUPPRIMER", statut `draft`), session Stripe Checkout réelle créée via le compte LIVE (`cs_live_...`), immédiatement expirée via l'API Stripe (`checkout.sessions.expire()`) pour qu'elle ne puisse jamais être payée, puis fiche supprimée (`forceDelete()`). Le correctif a d'abord été testé en le déposant temporairement sur le fichier serveur (hors `git`) le temps de la vérification LIVE, puis le fichier serveur a été restauré à l'état suivi par `git` avant tout commit — le correctif définitif passe par le pipeline de déploiement normal (commit + push + CI), jamais par une modification manuelle durable du serveur.

Suite complète (790 tests) revérifiée après ce correctif.

## 99. Migration reCAPTCHA v3 → v2 "case à cocher" (07/12/2026, demande client après échec non résolu de la clé v3 en prod — voir §98)

**Contexte** : après restauration de la clé v3 (§98), le client a signalé en prod `"Le champ recaptcha token est obligatoire"` sans jamais voir de case à cocher (comportement normal pour v3 — invisible par design — mais le jeton n'était jamais obtenu côté navigateur). Tout le reste a été vérifié correct côté serveur (clé reconnue par Google, site_key bien servie sur `/annuaire/deposer`, JS bundle de prod contenant bien la logique recaptcha, attribut `data-recaptcha-action` présent sur le formulaire, aucun CSP ne bloque `google.com`, réseau serveur→Google fonctionnel) — le seul maillon non testable sans navigateur réel était `grecaptcha.execute()` en conditions réelles (aucun outil de navigateur disponible dans cette session). Plutôt que de continuer à deviner (clé mal enregistrée côté domaine Google ? bloqueur de pub ? autre ?), le client a tranché : nouvelle clé reCAPTCHA v2 "case à cocher" créée dans la console Google et renseignée dans `.env` (local ET prod) — demande explicite d'adapter le code en conséquence.

**Différences fonctionnelles v3 → v2** qui ont nécessité une vraie migration de code (pas qu'un changement de clé) :
- v3 : invisible, déclenché par `grecaptcha.execute(siteKey, {action})` côté JS à la soumission, réponse `siteverify` avec un score 0-1 et l'`action` à vérifier.
- v2 "case à cocher" : widget visible (`<div class="g-recaptcha" data-sitekey="...">`), pose LUI-MÊME son propre champ cookie `g-recaptcha-response` une fois coché — aucune action JS custom nécessaire à la soumission. Réponse `siteverify` : seulement `success` (pas de score, pas d'action).

**Changements** :
- `app/Rules/Recaptcha.php` : suppression des vérifications `score`/`action`, ne reste que `success`. `$action` conservé uniquement pour le contexte des logs.
- `config/services.php` : suppression de `recaptcha.min_score` (devenu inutile).
- `resources/js/recaptcha.js` **supprimé entièrement** — plus aucune logique JS custom nécessaire, le widget Google gère tout lui-même. Import retiré de `resources/js/app.js`.
- `resources/views/components/layouts/app.blade.php` : le `<meta name="recaptcha-site-key">` est remplacé par le chargement direct de `https://www.google.com/recaptcha/api.js` (une seule fois, rendu automatique de tous les `.g-recaptcha` présents sur la page).
- Nouveau composant `resources/views/components/ui/recaptcha-widget.blade.php` — widget réutilisable, posé juste avant le bouton de soumission sur les 12 formulaires publics concernés (annuaire, agenda, actualités, annonces, contact, avis film, connexion/inscription éditeur, mot de passe oublié, newsletter, alerte recherche). Les deux formulaires compacts en ligne (newsletter sur l'accueil, alerte recherche) ont été restructurés (le widget passe sur sa propre ligne) — la case Google a une largeur fixe (~300px) incompatible avec un layout `flex-row` très serré ; un ajustement visuel fin (espacement) reste possible mais non bloquant.
- 11 contrôleurs (`CinemaController`, `ClassifiedController`, `ContactController`, `EditorAuthController` ×3, `EventController`, `ListingController`, `NewsController`, `NewsletterSubscriptionController`, `SearchController`) : clé de validation renommée `recaptcha_token` → `g-recaptcha-response` (nom du champ posé par le widget Google lui-même, pas un nom custom). `ContactController`, `ListingController`, `NewsController`, `ClassifiedController` : même renommage dans leurs `->except([...])` lors de la création/mise à jour des modèles (le champ ne doit jamais être écrit en base).
- Tests : `RecaptchaTest.php` réécrit (suppression des cas de test `score`/`action`, champ renommé) ; `FormErrorsVisibilityTest.php` mis à jour (champ renommé).

**Vérifié** : clé v2 confirmée identique (par hash SHA-256, sans jamais afficher la valeur) entre `.env` local et `.env` production ; secret key confirmée authentique auprès de Google (`siteverify` avec jeton bidon → `invalid-input-response`, pas `invalid-keys`) ; build Vite (`npm run build`) sans erreur ; suite complète 788 tests passés (790 − 2 : les deux tests `score`/`action` qui n'ont plus de sens en v2 ont été retirés, pas de régression).

**Non vérifiable sans navigateur réel** (toujours pas d'outil de navigateur disponible dans cette session) : le rendu visuel effectif du widget et son bon fonctionnement en conditions réelles. Recommandation : le client doit tester une vraie soumission sur chacun des 12 formulaires en prod pour confirmer visuellement que la case s'affiche et fonctionne correctement, en particulier sur les deux formulaires compacts (newsletter, alerte recherche) où un ajustement de mise en page pourrait être souhaitable selon le rendu réel.

## 100. Correctif tarif annuaire (08/12/2026) + historique des tentatives de paiement Stripe avec digest quotidien réservé au développeur

**Bug réel corrigé** : `STRIPE_LISTING_PRICE_CENTS=100` en prod ET en local (devrait être `10000`, soit 100€ en centimes) — un dépôt de fiche annuaire payante facturait 1,00€ au lieu de 100€ annoncés. Trouvé et corrigé en quelques minutes car déjà repéré au bon endroit par le client ("le tarif... est devenu €1.00"). Corrigé dans les deux `.env` (jamais versionnés) puis `config:clear && config:cache` rejoué en prod via SSH — vérifié en direct (`config('services.stripe.listing_price_cents')` renvoie bien `10000` après rebuild du cache).

**Demande client** : "je voudrais un log si le paiement avait été bloqué ou pas" — un historique persistant de chaque tentative de paiement (dépôt de fiche OU espace client), avec étape/statut, email, fiche concernée — plus un email quotidien récapitulatif, réservé à Rado SEUL ("mais pas par Erick car c'est technique").

**Implémentation** :
- Nouvelle table `payment_attempts` (migration `2026_12_08_090000_create_payment_attempts_table`) : une ligne PAR ÉVÈNEMENT (pas une ligne mise à jour en place) — garde une trace même d'un paiement jamais arrivé à son terme. Colonnes : `listing_id` (nullable, `nullOnDelete`), `origin`, `status`, `listing_title`/`email` (instantanés au moment de l'évènement, indépendants d'une fiche renommée/supprimée après coup), `stripe_checkout_session_id`, `amount_cents`, `note`.
- `App\Models\PaymentAttempt` : constantes `ORIGIN_SUBMISSION`/`ORIGIN_EDIT_SPACE` (les deux points d'entrée réels du paiement, voir §83/ListingController::store() vs ListingPaymentController::checkout()) et `STATUS_INITIATED`/`STATUS_BLOCKED`/`STATUS_SUCCEEDED`/`STATUS_CANCELLED`/`STATUS_WEBHOOK_REJECTED`. Fabrique `logFor()` centralisée (évite de répéter l'instantané titre/email à chaque point d'appel).
- Points de journalisation (chacun couvert par un test, voir `ListingPaymentTest`) :
  - `ListingController::store()` (paiement immédiat au dépôt) et `ListingPaymentController::checkout()` (espace client) : `INITIATED` juste après une session Stripe créée avec succès, `BLOCKED` dans le `catch (Throwable)` existant (erreur API Stripe) — ces deux contrôleurs géraient déjà ce `catch`, seule la journalisation est ajoutée, le comportement/les messages affichés au visiteur sont INCHANGÉS.
  - `ListingPaymentController::cancel()` : `CANCELLED` (le client est revenu de Stripe sans payer).
  - `StripeWebhookController::handle()` : `WEBHOOK_REJECTED` si la signature HMAC est invalide (signal utile : une tentative bloquée/suspecte, pas seulement une erreur).
  - `StripePaymentService::markListingAsPaid()` : `SUCCEEDED` lors de l'application réelle du paiement (source de vérité serveur-à-serveur, voir §83) ; `WEBHOOK_REJECTED` si la fiche visée par le webhook est introuvable. Le passage idempotent (webhook Stripe renvoyé deux fois pour la même session, déjà géré avant cette fonctionnalité) ne crée volontairement PAS de deuxième ligne `SUCCEEDED` — déjà journalisé au premier passage.
  - Volontairement PAS de journalisation sur `ListingPaymentController::success()` : cette page n'est qu'un retour navigateur non authentifiant (voir docblock existant), seul le webhook fait foi — une ligne ici ferait doublon avec `SUCCEEDED` du webhook sans rien garantir de plus.
- `config/services.php` → `payment_attempts_digest.email` (env `PAYMENT_ATTEMPTS_DIGEST_EMAIL`) : destinataire VOLONTAIREMENT séparé de `admin_notifications.emails`/`ADMIN_NOTIFICATION_EMAILS` (qui recevra un jour l'email d'Erick, voir commentaire déjà présent dans `.env`) — contenu technique (session Stripe, erreurs API, webhook), jamais envoyé à l'équipe commerciale. Vide = no-op silencieux, même convention que `AdminNotifier`.
- `App\Console\Commands\SendPaymentAttemptsDigest` (`payments:send-attempts-digest`) : récapitule les tentatives des dernières 24h via `App\Mail\PaymentAttemptsDigest` (tableau markdown : heure, fiche, email, origine, statut, détail). Envoyé même sans aucune tentative (contenu "RAS") plutôt que de rester silencieux ce jour-là, pour confirmer que la surveillance elle-même tourne toujours. Un échec d'envoi (SMTP down) est journalisé mais ne fait jamais échouer la commande (ne doit jamais casser la suite de la chaîne `webcron:run`).
- Enregistré dans `App\Console\Commands\RunWebCron::handle()` (déclenchement réel en production, hébergement mutualisé sans crontab, voir §27) ET dans `routes/console.php` (`Schedule::command(...)->daily()`, utile seulement en local via `schedule:work`).

**Vérifié** : 4 nouveaux tests dans `ListingPaymentTest.php` (initiated/blocked/cancelled/webhook_rejected/succeeded/idempotence-sans-doublon) + `PaymentAttemptsDigestTest.php` (destinataire développeur seul, email vide = no-op, digest vide envoyé quand même, fenêtre 24h respectée) — tous passent, aucune régression sur le reste de la suite.

## 101. Images "letterbox" (plus de têtes coupées) + historique de fréquentation/soumission des 4 formulaires publics (10/12/2026)

**Demande client (image)** : captures à l'appui (carte agenda + page détail), une photo à 2 personnes se retrouvait recadrée tête coupée — "l'image n'est pas parlante". Référence donnée : aeromorning.com (image entière toujours visible, bandes de couleur comblant le cadre). Portée confirmée par le client : partout où le même composant est utilisé (pas seulement agenda/théâtre).

- **CSS (partout, zéro retraitement)** : `resources/views/components/ui/event-thumbnail.blade.php` et `resources/views/components/ui/entity-image.blade.php` — remplacé `object-cover` par `object-contain` sur un conteneur `bg-[#CC0000]` qui comble les bandes restantes. Ces 2 composants couvrent TOUTES les images réelles du site (agenda/théâtre, cinéma, annonces, actualités, annuaire, accueil) — un seul changement se propage partout. `resources/views/agenda/index.blade.php` et `agenda/show.blade.php` passaient explicitement `object-cover` en classe du composant (callers) : retiré, sinon la règle CSS du composant et celle du caller entraient en conflit (même spécificité, Tailwind émet ses utilitaires `object-*` dans un ordre fixe indépendant de l'ordre des classes dans le HTML — `object-cover` aurait gagné silencieusement).
- **Backend (fiches annuaire ET annonces, vignettes `card` uniquement)** : les photos de `Listing`/`Classified` passent par `App\Models\Concerns\HasOptimizedMediaConversions` (Spatie Media Library) — la conversion `card` (grilles/vignettes) recadrait en dur (`Fit::Crop` 640×480, AVANT même que le CSS ne s'applique, donc insensible au correctif CSS ci-dessus). La conversion `display` (fiche détaillée), elle, ne recadre déjà pas (`Fit::Max`) — inchangée, déjà bien traitée par le correctif CSS seul. Changé `Fit::Crop` → `Fit::FillMax` + fond `'#CC0000'` (5ᵉ paramètre de `Image::fit()`, voir `vendor/spatie/image/src/Image.php`) : incruste l'image entière, centrée, sur un canevas 640×480 fixe, sans jamais suragrandir une image plus petite (`DoNotUpsize`). Partagé par `Listing` ET `Classified` (même trait) — un seul changement corrige les deux.
- **Photos déjà en ligne** : gardent leur ancienne vignette `card` (recadrée en dur) jusqu'à régénération explicite — un retraitement systématique au déploiement serait bien trop lourd (milliers de fiches en prod, bien plus qu'en local). Régénérées manuellement en production après déploiement via SSH, commande Spatie déjà fournie par le package (aucun script custom nécessaire) :
  ```
  php artisan media-library:regenerate "App\Models\Listing" --only=card --force
  php artisan media-library:regenerate "App\Models\Classified" --only=card --force
  ```
- **Test** : `OptimizedMediaConversionsTest::test_a_portrait_logo_keeps_its_full_card_canvas_letterboxed_in_brand_red` — upload d'une photo portrait (400×800), vérifie que la vignette `card` générée reste 640×480 PLEIN FORMAT (pas juste réduite à la largeur de la photo insérée) et qu'un pixel de coin (toujours dans la bande ajoutée pour une photo portrait) est bien rouge marque (tolérance ±5 sur chaque canal, la compression webp avec perte ne restitue jamais la couleur exacte au pixel près).

**Demande client (log formulaires)** : "mets en place un log que tu m'enverras pour toutes les personnes qui visitent la page Publier de chaque entité [...] ainsi que le statut de réussite des publications" — comprendre si les visiteurs reculent devant le tarif payant/le formulaire gratuit limité (fiches annuaire) ou ont des difficultés à le remplir. Décidé avec le client : portée = recadrage partout + fiches annuaire au moins sur leur page principale (déjà couvert par le CSS, voir ci-dessus, le chantier `card` a suivi en bonus) ; destinataire du nouveau log = développeur SEUL (donnée encore brute, pas interprétée pour l'équipe commerciale — même choix que §100).

- **Visites** : réutilise telle quelle l'infrastructure EXISTANTE `App\Services\Stats\PageViewService`/`Controller::recordPageView()` (déjà utilisée sur chaque `index()`/`show()` public, jamais sur `create()` jusqu'ici) — un appel ajouté dans `create()` des 4 contrôleurs (`ClassifiedController`, `EventController`, `ListingController`, `NewsController`), `entity_type` = `'{type}_create'` (`etablissement_create`, `annonce_create`, `evenement_create`, `actualite_create`). Zéro nouvelle table, zéro nouveau mécanisme — le dashboard admin existant (`PageViewsByTypeChart`...) les affichera aussi, gratuitement.
- **Soumissions** : nouvelle table `publish_attempts` (une ligne par soumission, succès OU échec — voir `App\Models\PublishAttempt`, même esprit que `PaymentAttempt` §100). Dans chaque `store()` : le `$request->validate([...])` existant est enveloppé d'un `try/catch(ValidationException)` — échec journalisé (email si connu + résumé des erreurs via `Arr::flatten($e->errors())`) PUIS l'exception est relancée (`throw $e`) pour préserver EXACTEMENT le comportement existant (redirection avec erreurs, rien ne change pour le visiteur) ; succès journalisé juste après la création de l'entité en base. Pour `ListingController::store()` spécifiquement, le tier choisi (`free`/`paid`) est capturé dans `note` même en cas d'échec — permet de distinguer au digest un abandon sur le choix payant d'un simple souci de remplissage.
- **Digest quotidien** (`App\Console\Commands\SendPublishAttemptsDigest`, `publish:send-attempts-digest`) : un tableau "visites / publiées / échouées" par formulaire (visites via `PageViewService::totalCount()`, soumissions via `PublishAttempt`) + le détail de chaque soumission échouée (heure, formulaire, email, raison) pour diagnostiquer une vraie friction de formulaire. `config('services.publish_attempts_digest.email')` (env `PUBLISH_ATTEMPTS_DIGEST_EMAIL`) — vide = no-op. Enregistré dans `RunWebCron::handle()` (production) et `routes/console.php` (local).

**Vérifié** : `PublishAttemptsTest.php` (7 tests : page view par entité, succès/échec journalisés pour les 4 entités, tier capturé pour l'annuaire) + `PublishAttemptsDigestTest.php` (4 tests : destinataire développeur seul, fenêtre 24h, digest "RAS" envoyé quand même) — tous passent.

**Préconisations UX/UI données au client** (hors périmètre de ce chantier, conseil uniquement, aucun code associé) pour améliorer l'attractivité/l'accessibilité des 4 formulaires publics :
- Fiche annuaire (le plus long des 4, 15 champs, page unique sans étapes) : le choix gratuit/payant est déjà affiché EN PREMIER sur le formulaire (pas caché plus bas) — un éventuel recul ne vient donc pas de sa visibilité mais possiblement de son contenu (comparatif gratuit/payant pas assez concret) ou de la longueur perçue du formulaire qui suit. Un tableau comparatif clair (colonnes gratuit/payant, lignes = fonctionnalités) juste après le choix, avant le reste du formulaire, rendrait la valeur du payant plus tangible sans attendre la fin.
- Découper visuellement les formulaires longs (annuaire, actualités) en groupes de champs avec un sous-titre ("Informations pratiques", "Visuel"...), même sur une seule page (pas besoin d'un assistant multi-étapes) — réduit la charge perçue sans changer la logique serveur.
- Validation : les erreurs n'apparaissent qu'après soumission complète (comportement Laravel standard) — un retour immédiat au blur sur les champs les plus souvent en échec (d'après le futur digest) éviterait un aller-retour complet pour une faute mineure.
- Upload photo : préciser le format/poids maximum AVANT le clic ("JPEG/PNG/WebP, 4 Mo max") plutôt qu'après un rejet — évite un essai-erreur frustrant.
- Une fois le digest en place quelques semaines, les causes d'échec les plus fréquentes qu'il révèle devraient guider les priorités réelles plutôt que ces hypothèses générales.

## 102. Audit UX/confiance complet (11/12/2026) : pages légales, confirmation de paiement, filtre de recherche, pages d'erreur, cohérence des vignettes, retour de chargement

Suite à l'analyse demandée le 11/12/2026 ("qu'est-ce qu'il faut améliorer en UI/UX, fonctionnellement, pour que les gens aient confiance de payer"), implémentation de l'ensemble des recommandations (demande client : "traite tout"). Vérifié au préalable dans `old/` (legacy Laravel 5 + Nuxt.js + dumps SQL) : AUCUNE page mentions légales/CGV/confidentialité n'y a jamais existé — seule trouvaille : une "Charte ToulouseWeb" (CGU de l'ancien "Espace Rencontres", fonctionnalité disparue, société listée SARL alors que l'immatriculation actuelle est une SAS) — non réutilisable telle quelle. Informations société réelles fournies par le client le 11/12/2026 (SIRET 433 308 269 00011, en cours de renouvellement RCS selon le client ; SAS TOULOUSEWEB ; siège Aéroport B.39 Z.Aviation d'Affaires 31700 Blagnac ; Erick VAN AELST Président).

- **Pages légales/institutionnelles** (`/mentions-legales`, `/confidentialite`, `/cgv`, `/a-propos`) : le footer liait déjà vers les deux premières sans qu'aucune route n'existe (404 en prod). Nouveau `App\Http\Controllers\StaticPageController` + vue générique `resources/views/pages/show.blade.php`, contenu stocké dans `Page::content` (migration `seed_legal_pages`, même modèle que `home`/`contact`) — éditable ensuite par le client sans déploiement via Filament (`PageResource`, champ `content` en RichEditor). CGV rédigées spécifiquement pour la formule payante annuaire (100€/an, paiement unique non reconduit automatiquement, renonciation au délai de rétractation pour exécution immédiate). Testé par `LegalPagesTest` (contenu + désactivation `is_active` → 404 + liens footer).
- **Confirmation de paiement par email** (`App\Services\Payments\StripePaymentService::markListingAsPaid()`) : Stripe envoie déjà son propre reçu, mais rien ne confirmait depuis ToulouseWeb lui-même que la fiche avait bien été mise à jour (tier + nouvelle échéance). Réutilise `App\Support\SubmitterNotifier` (mécanisme déjà existant, jamais une nouvelle classe Mailable) — email synchrone, échec journalisé sans jamais faire échouer le paiement déjà appliqué. Testé par `ListingPaymentTest::test_mark_listing_as_paid_sends_a_confirmation_email_to_the_submitter`.
- **Réassurance paiement au bon endroit** : le texte "paiement sécurisé Stripe" n'existait que sur le formulaire de dépôt (`annuaire/create.blade.php`), jamais à côté du VRAI bouton qui déclenche le paiement (`annuaire/edit-space.blade.php`, boutons "Payer 100€"/"Renouveler maintenant") — ajouté sous chaque bouton.
- **Filtre de recherche par type** (`/recherche`) : `UnifiedSearchService::search()` accepte un `?type=` optionnel (`news`/`event`/`listing`/`classified`, valeur invalide silencieusement ignorée) qui limite la recherche à une seule section AVANT de prendre le top `$limit`, pour qu'un résultat pertinent d'une section ne soit plus évincé par des résultats plus récents d'une autre. Pastilles de filtre ajoutées dans `recherche/index.blade.php`. `App\Console\Commands\SendSearchAlerts` (seul autre appelant) passe `type: null` implicitement — comportement inchangé.
- **Pages d'erreur 404/500** (`resources/views/errors/`) : Laravel servait sa page blanche générique pour toute route inconnue. La vue `404` réutilise `<x-layouts.app>` (liens vers les sections + recherche). La vue `500` est VOLONTAIREMENT autonome (HTML/CSS inline, zéro composant Blade, zéro requête BDD) : elle doit pouvoir s'afficher même dans le pire scénario (panne base de données) — dépendre de `<x-layouts.app>` (qui interroge `SiteSetting`/`PartnerSite`) ferait échouer la page d'erreur elle-même dans ce cas précis.
- **Cohérence des vignettes cinéma** : la grille principale "Tous les films à l'affiche" de `cinema/index.blade.php` utilisait un balisage custom au lieu du composant partagé `<x-ui.card>` déjà utilisé juste au-dessus par "Les plus commentés" — unifié sur `<x-ui.card>`. Ajout d'un prop `aspect` (`'4/3'` par défaut, `'2/3'` pour les affiches de film portrait) au composant : les classes Tailwind complètes (`aspect-[4/3]`/`aspect-[2/3]`) sont écrites en dur dans un tableau PHP plutôt que construites par interpolation (`aspect-[{{ $aspect }}]`), car le scanner JIT de Tailwind ne détecte que des chaînes littérales présentes dans le code source — même piège que `object-cover`/`object-contain` au §101.
- **Retour de chargement sur les boutons de soumission** (`resources/views/components/ui/button.blade.php`) : aucun bouton du site n'indiquait qu'un clic avait été pris en compte (paiement Stripe notamment), laissant la porte ouverte aux doubles clics. Ajouté directement dans le composant partagé (`x-data`/Alpine, déjà utilisé ailleurs sur le site) : au clic, si le formulaire est valide (`checkValidity()`), désactive le bouton et affiche un spinner. Limité à `$tag === 'button'` (jamais aux liens `$tag === 'a'`, vérifié qu'aucun usage du composant n'est un `type="button"` pur). `setTimeout(...)` avant de passer `loading = true` : désactiver le bouton de façon synchrone dans son propre gestionnaire de clic peut empêcher certains navigateurs d'enclencher la soumission native — le délai laisse l'action par défaut se déclencher d'abord.
- **Image OG sociale (1200×630)** : déjà repéré et documenté comme manquant au §24 (repli actuel sur le favicon 180×180) — reste À FOURNIR par le client (vrai visuel bannière), aucune génération possible sans asset graphique réel.

**Vérifié** : suite complète (`php artisan test`) + `npm run build` (classes Tailwind dynamiques confirmées présentes dans le CSS compilé).

## 103. Bug réel trouvé en préparant la newsletter Noël : le champ "Contenu" échappait tout code HTML collé (11/12/2026)

En préparant une campagne de relance Noël (objet/texte d'aperçu/contenu HTML rédigés pour le client, avec 3 boutons d'appel à l'action vers les formulaires de dépôt publics), le client a collé le code HTML fourni dans le champ "Contenu" du formulaire Newsletter de l'admin et testé l'envoi : les balises (`<p>`, `<a href="...">`...) s'affichaient en clair dans l'email reçu au lieu d'être interprétées (capture d'écran à l'appui).

**Cause** : `NewsletterResource::form()` utilisait `Forms\Components\RichEditor::make('body_html')` — un éditeur VISUEL (WYSIWYG, basé sur TipTap). Coller du code HTML dans un tel éditeur l'insère comme simple texte affiché (il n'y a rien à "interpréter", l'éditeur ne voit que des caractères `<`/`>` à afficher) ; à l'enregistrement, ces caractères sont échappés en entités (`&lt;p&gt;`...) pour qu'ils continuent de s'afficher tels quels n'importe où ensuite — exactement le bug observé. Filament 3.3 (version installée) n'a pas de bouton "voir la source HTML" sur `RichEditor`, et aucun package d'éditeur de code n'est installé.

**Correctif (v1)** : remplacé `RichEditor` par un simple `Forms\Components\Textarea` pour `body_html` — mais le client utilise aussi l'éditeur visuel pour des campagnes composées directement à la main, sans HTML préparé à l'avance ("des fois les newsletters vont être faites directement avec l'éditeur non plain texte").

**Correctif (v2, définitif)** : les 2 éditeurs cohabitent, choisis par un `Forms\Components\Radio::make('content_mode')` ("Éditeur visuel" / "Code HTML") AU-DESSUS du champ. Ce radio n'existe pas sur le modèle (`->dehydrated(false)`) — il ne fait que décider, à l'affichage, lequel des 2 champs `body_html` (un `RichEditor`, un `Textarea`, le MÊME nom de champ dans les 2 cas) est visible ET actif :
```php
Forms\Components\RichEditor::make('body_html')
    ->visible(fn (Get $get) => $get('content_mode') !== 'html')
    ->dehydrated(fn (Get $get) => $get('content_mode') !== 'html')
    ->required(fn (Get $get) => $get('content_mode') !== 'html'),
Forms\Components\Textarea::make('body_html')
    ->visible(fn (Get $get) => $get('content_mode') === 'html')
    ->dehydrated(fn (Get $get) => $get('content_mode') === 'html')
    ->required(fn (Get $get) => $get('content_mode') === 'html'),
```
Seul le champ actif est "dehydraté" (envoyé à la sauvegarde) — sans ça, le champ masqué écraserait silencieusement la valeur de l'autre à chaque enregistrement. Défaut du mode : `'html'` en MODIFICATION d'une campagne existante (le contenu en base est toujours du HTML valide, jamais à risque d'être déformé en ouvrant le formulaire) ; `'visual'` en CRÉATION (cas le plus courant : une campagne simple tapée à la main). Au besoin, rien n'empêche de rebasculer manuellement sur "Éditeur visuel" pour une campagne déjà en HTML — mais TipTap (le moteur de `RichEditor`) ne préserve pas forcément les attributs `style` personnalisés (ex. les boutons rouges de la newsletter Noël) : rebasculer puis ré-enregistrer sans avoir touché au contenu risquerait de les perdre. Rester en "Code HTML" pour retoucher un contenu HTML préparé à l'avance.

**Pour la campagne Noël précise** : le brouillon existant en prod doit être rouvert (il s'ouvrira en mode "Code HTML" par défaut) et son contenu recollé — le texte déjà collé dans l'ancien RichEditor reste échappé en base, il faut le remplacer, pas juste changer de mode.

## 104. Fiches annuaire "en attente de validation" à tort payantes + doublons legacy jamais nettoyés (11/12/2026)

Signalé par le client (capture d'écran de l'admin, filtre "En attente de validation") : de nombreux doublons visibles (ex. "JP AUTOS, Epaviste" × 4, "en trois clics" × 3) et toutes marquées "Payante" alors qu'aucun paiement n'a été effectué.

**Diagnostic** (vérifié directement en base via SSH avant tout correctif) :
- 87 fiches `pending` au total, TOUTES créées dans la même fenêtre de 3 secondes le 06/09/2026 — c'est la migration historique `MigrateListings` (`t_article` legacy -> `listings`, voir TECHNICAL_DOCUMENTATION.md §10), pas une action récente.
- 84 des 87 avaient `tier = 'paid'`, mais **zéro** ligne dans `payment_attempts` pour la moindre d'entre elles. Cause : `MigrateListings::handle()` copiait `t_article.payant` (un CHOIX de formule fait au dépôt sur l'ancien site, jamais une confirmation de paiement) directement vers `tier = 'paid'`, quel que soit le statut — y compris pour des fiches `pending` (statut 2 = jamais validées, ni sur l'ancien site ni sur celui-ci).
- 68 des 87 fiches `pending` sont des doublons (24 groupes de même titre+téléphone, 2 à 4 exemplaires). Vérifié que ce n'est PAS un bug de `MigrateListings` (idempotent par `legacy_id`, un `updateOrCreate` ne peut pas dupliquer) : chaque doublon a un `legacy_id` DISTINCT — la table legacy `t_article` contenait déjà ces doublons avant même la migration (jamais nettoyés côté ancien site, cohérent avec leur statut `pending` jamais validé là-bas non plus).

**Correctif** :
- `app/Console/Commands/Migration/MigrateListings.php` : `tier = 'paid'` n'est plus déduit de `payant` que pour les fiches `published`/`archived` (déjà vécues comme réellement en ligne à un moment, confiance historique conservée) — jamais pour `pending`/`draft`. Corrige la cause pour tout futur ré-import legacy.
- Migration de correction `2026_12_11_100000_fix_and_dedupe_pending_listings` (même esprit que `2026_12_02_100000_backfill_premium_until_for_legacy_paid_listings`, `DB::table()` plutôt qu'Eloquent pour ne pas déclencher les hooks de `Listing::booted()`) :
  1. Toute fiche `pending` + `tier = 'paid'` repasse `free` (`paid_at`/`premium_until` remis à `null`).
  2. Dédoublonnage par (titre, téléphone) parmi les fiches `pending` : conserve la plus complète du groupe (description/adresse/email/site renseignés), à défaut la plus ancienne (`legacy_id` le plus petit) ; les autres sont supprimées en SOFT DELETE (`deleted_at`, restaurable depuis l'admin). Naturellement idempotente (rejouer ne retrouve plus de doublons ni de `pending`+`paid`).
- `down()` volontairement vide (même raisonnement que §83/la migration de référence citée ci-dessus) : impossible de distinguer après coup une fiche corrigée ici d'une fiche légitimement redevenue payante ou recréée depuis.

**Vérifié** : `tests/Feature/PendingListingsCleanupTest.php` (6 tests : correction du tier à tort payant, fiches `published` non affectées, dédoublonnage en gardant la plus complète, égalité départagée par `legacy_id`, fiche sans doublon non affectée, ré-exécution sans effet de bord) — tous passent, + suite complète.
