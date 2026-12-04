@php
    $siteSettings = \App\Models\SiteSetting::current();
    // Structure de navigation cible (remplace le menu codé en dur dans
    // Header.vue du legacy, voir TECHNICAL_DOCUMENTATION.md §6). Les entrées
    // Restaurants/Enfants/Sports/Mariages/Spectacles/Sorties sont des
    // catégories de l'annuaire, Théâtre une catégorie de l'agenda (brief §6) —
    // regroupées ici en menus déroulants plutôt qu'en entrées de premier niveau.
    $primaryNav = [
        ['label' => 'Actualités', 'href' => '/actualites'],
        ['label' => 'Agenda', 'href' => '/agenda'],
        ['label' => 'Théâtre', 'href' => '/agenda/theatre'],
        ['label' => 'Annonces', 'href' => '/annonces'],
        // Lignes de transport Tisséo (brief roadmap "contenu", 14/10/2026,
        // demande client : "ajoute un menu transport").
        ['label' => 'Transports', 'href' => '/transports'],
        ['label' => 'Contact', 'href' => '/contact'],
    ];
    // Demande client (05/10/2026) : sous-menu "Panorama" sous "Cinéma" — la
    // page Panorama étant redevenue une page à part entière (voir
    // CinemaController::panorama(), TECHNICAL_DOCUMENTATION.md §68), "Cinéma"
    // passe d'un lien simple à un menu déroulant comme "Annuaire" ci-dessous.
    $cinemaNav = [
        ['label' => 'Tous les cinémas', 'href' => '/cinema'],
        ['label' => 'Panorama', 'href' => '/cinema/panorama'],
    ];
    $annuaireNav = [
        ['label' => 'Tout l\'annuaire', 'href' => '/annuaire'],
        ['label' => 'Restaurants', 'href' => '/annuaire/restaurants'],
        ['label' => 'Enfants', 'href' => '/annuaire/enfants'],
        ['label' => 'Sports', 'href' => '/annuaire/sports'],
        ['label' => 'Mariages', 'href' => '/annuaire/mariage'],
        ['label' => 'Spectacles', 'href' => '/annuaire/spectacles'],
        ['label' => 'Sorties & Loisirs', 'href' => '/annuaire/sorties'],
    ];
    // Les 4 dépôts publics (brief §5/§6/§8, demande client) n'étaient
    // accessibles que depuis leur propre page de section (bouton "+" sur
    // /annonces, /agenda, /annuaire, /actualites) — invisibles partout
    // ailleurs sur le site, y compris la homepage. Regroupés ici en un seul
    // menu "Publier" visible sur TOUTE page (remplace l'unique bouton
    // "Déposer une annonce" qui laissait les 3 autres formulaires sans
    // aucun accès global).
    $publishNav = [
        ['label' => 'Déposer une annonce', 'href' => '/annonces/deposer'],
        ['label' => 'Proposer un événement', 'href' => '/agenda/proposer'],
        ['label' => 'Ajouter mon établissement', 'href' => '/annuaire/deposer'],
        ['label' => 'Proposer une actualité', 'href' => '/actualites/proposer'],
    ];
@endphp
<header x-data="{ mobileOpen: false, annuaireOpen: false, cinemaOpen: false, publishOpen: false, accountOpen: false }" class="sticky top-0 z-40 border-b border-ink-100 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-[96rem] items-center justify-between gap-1 px-4 sm:px-6 lg:px-6">
        <a href="{{ url('/') }}" class="flex shrink-0 items-stretch self-stretch gap-2 font-heading text-xl font-bold text-brand-600">
            @if ($siteSettings->logo_url)
                {{-- Logo réel ToulouseWeb : texte blanc sur fond transparent
                (confirmé identique octet pour octet à la prod, voir
                TECHNICAL_DOCUMENTATION.md §13) — invisible sur l'entête clair
                de la refonte sans ce fond, le nom du site n'est donc pas
                répété à côté (déjà présent dans le logo lui-même). Encart
                sur toute la hauteur de l'entête (demande client) en rouge
                #CC0000 (couleur de marque, PAS un fond sombre neutre). --}}
                {{-- style inline en complément de la classe Tailwind : la
                classe arbitraire bg-[#CC0000] dépend d'un rebuild des assets
                (npm run build) pour apparaître dans le CSS compilé — le
                style inline garantit la couleur même si ce rebuild est
                oublié après un futur changement. --}}
                <span class="flex h-full items-center rounded-lg bg-[#CC0000] px-4" style="background-color:#CC0000">
                    <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name }}" class="h-11 w-auto">
                </span>
            @else
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-accent-500" aria-hidden="true"></span>
                {{ $siteSettings->site_name }}
            @endif
        </a>

        {{-- Seuil dédié `nav:` (1200px, voir --breakpoint-nav dans
        resources/css/app.css) plutôt qu'un breakpoint standard (demande
        client, 29/10/2026 : "le menu ne doit passer en hamburger qu'en
        dessous de 1200px, des clients ont des PC à petit écran"). Mesuré en
        réel (Playwright) que les 8 entrées + logo + bouton "Publier" en
        texte agrandi/gras ne tiennent PAS à 1200px avec un espacement
        confortable — d'où le menu compact ci-dessous (padding/espaces
        réduits, texte toujours plus grand qu'à l'origine) : seul moyen de
        respecter à la fois "visible dès 1200px" ET "texte plus gros/gras"
        sans tronquer la barre.

        L'ajout ultérieur de la loupe "Rechercher" et du bouton "Mon
        compte"/"Se connecter" (chantiers du 26/11 et du 17/11/2026) a
        repoussé cette limite : repéré le 04/12/2026 (retour client : "je ne
        vois pas la loupe") que ces deux blocs pouvaient finir poussés hors
        du cadre visible à 1200px. Une première correction regroupait tout
        le bloc nav+Publier+loupe+compte dans un conteneur `overflow-x-auto`
        — RETIRÉ le jour même (retour client : "les dropdowns du menu
        Publier ont sauté") : `overflow-x: auto` sans `overflow-y` explicite
        calcule ce dernier à `auto` également (règle CSS, pas une
        bizarrerie Tailwind), ce qui tronquait tout sous-menu en `position:
        absolute` (Annuaire/Cinéma/Publier/Compte) dépassant la hauteur de
        ce conteneur — un bug bien pire que celui qu'on cherchait à éviter.
        Seule la compaction de "Mon compte"/"Se connecter" en icône
        ci-dessous (qui ne touche à aucun `overflow`) est conservée. --}}
        <nav class="hidden items-center gap-0.5 nav:flex" aria-label="Navigation principale">
            <div class="relative" @mouseleave="annuaireOpen = false">
                <button
                    type="button"
                    @click="annuaireOpen = !annuaireOpen"
                    @mouseenter="annuaireOpen = true"
                    class="flex items-center gap-1 rounded-lg border border-[#CC0000] bg-[#CC0000]/85 px-2.5 py-2 text-base font-semibold text-white hover:bg-[#CC0000]"
                    :aria-expanded="annuaireOpen.toString()"
                >
                    Annuaire
                    <svg class="h-4 w-4 shrink-0 transition-transform" :class="{ 'rotate-180': annuaireOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                {{-- Le décalage visuel entre le bouton et le sous-menu se fait
                via `pt-1` DANS ce conteneur (pas `mt-1` sur la boîte visible) :
                un `margin-top` externe laisse un espace mort entre le bouton
                et le sous-menu qui n'appartient à AUCUN des deux — la souris
                y déclenche `mouseleave` sur le parent en traversant cet
                espace, fermant le menu avant même de l'atteindre. Avec
                `pt-1`, cet espace fait partie de la boîte de CE conteneur
                (positionné juste sous le bouton via `top-full`), donc le
                survol y reste bien "dans" un descendant du parent. --}}
                <div
                    x-show="annuaireOpen"
                    x-transition
                    x-cloak
                    class="absolute left-0 top-full w-56 pt-1"
                >
                    <div class="rounded-xl border border-ink-100 bg-white p-2 shadow-lg">
                        @foreach ($annuaireNav as $item)
                            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="relative" @mouseleave="cinemaOpen = false">
                <button
                    type="button"
                    @click="cinemaOpen = !cinemaOpen"
                    @mouseenter="cinemaOpen = true"
                    class="flex items-center gap-1 rounded-lg border border-[#CC0000] bg-[#CC0000]/85 px-2.5 py-2 text-base font-semibold text-white hover:bg-[#CC0000]"
                    :aria-expanded="cinemaOpen.toString()"
                >
                    Cinéma
                    <svg class="h-4 w-4 shrink-0 transition-transform" :class="{ 'rotate-180': cinemaOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                {{-- Même pattern pt-1 (pas mt-1) que le sous-menu Annuaire ci-dessus. --}}
                <div
                    x-show="cinemaOpen"
                    x-transition
                    x-cloak
                    class="absolute left-0 top-full w-48 pt-1"
                >
                    <div class="rounded-xl border border-ink-100 bg-white p-2 shadow-lg">
                        @foreach ($cinemaNav as $item)
                            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            @foreach ($primaryNav as $item)
                <a href="{{ $item['href'] }}" class="rounded-lg border border-[#CC0000] bg-[#CC0000]/85 px-2.5 py-2 text-base font-semibold text-white hover:bg-[#CC0000]">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="relative hidden shrink-0 nav:block" @mouseleave="publishOpen = false">
            <button
                type="button"
                @click="publishOpen = !publishOpen"
                @mouseenter="publishOpen = true"
                class="inline-flex items-center gap-1 rounded-full bg-brand-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700"
                :aria-expanded="publishOpen.toString()"
            >
                {{-- Libellé court entre 1200 et 1536px (place limitée en
                mode menu compact, voir docblock du <nav> ci-dessus) — texte
                complet au-delà, où la place ne manque plus. --}}
                <span class="2xl:hidden">Publier</span>
                <span class="hidden 2xl:inline">Publier une annonce</span>
                <svg class="h-4 w-4 shrink-0 transition-transform" :class="{ 'rotate-180': publishOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </button>
            {{-- Même pattern pt-1 (pas mt-1) que le sous-menu Annuaire
            ci-dessus — voir son commentaire pour le pourquoi. --}}
            <div x-show="publishOpen" x-transition x-cloak class="absolute right-0 top-full w-64 pt-1">
                <div class="rounded-xl border border-ink-100 bg-white p-2 shadow-lg">
                    @foreach ($publishNav as $item)
                        <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Recherche unifiée (chantier "optimisations" du 26/11/2026, voir
        App\Http\Controllers\SearchController) — icône seule, pas de texte,
        pour ne pas surcharger une nav déjà dense. --}}
        <a
            href="{{ route('recherche.index') }}"
            class="hidden shrink-0 items-center justify-center rounded-full p-2 text-ink-700 hover:bg-ink-50 nav:inline-flex"
            aria-label="Rechercher sur ToulouseWeb"
        >
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
            </svg>
        </a>

        {{-- Compte éditeur (demande client, 17/11/2026, point 3) — guard
        `editor` dédié (voir config/auth.php), totalement indépendant de
        l'auth admin Filament : un admin qui navigue sur le site public ne
        voit "Se connecter" que s'il n'est PAS connecté sur CE guard précis. --}}
        <div class="relative hidden shrink-0 nav:block" @mouseleave="accountOpen = false">
            @auth('editor')
                {{-- Icône seule entre 1200 et 1536px (place limitée en mode
                menu compact, voir docblock du conteneur englobant
                nav+Publier+loupe+compte ci-dessus) — texte complet au-delà. --}}
                <button
                    type="button"
                    @click="accountOpen = !accountOpen"
                    @mouseenter="accountOpen = true"
                    class="inline-flex items-center gap-1 rounded-full border border-ink-200 px-2.5 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-50 2xl:px-3"
                    :aria-expanded="accountOpen.toString()"
                    aria-label="Mon compte"
                >
                    <svg class="h-5 w-5 shrink-0 2xl:hidden" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 9a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm-6.5 8a6.5 6.5 0 1113 0 .75.75 0 01-.75.75h-11.5A.75.75 0 013.5 17z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden 2xl:inline">Mon compte</span>
                    <svg class="hidden h-4 w-4 shrink-0 transition-transform 2xl:block" :class="{ 'rotate-180': accountOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="accountOpen" x-transition x-cloak class="absolute right-0 top-full w-56 pt-1">
                    <div class="rounded-xl border border-ink-100 bg-white p-2 shadow-lg">
                        <a href="{{ route('editeur.mes-publications') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">Mes publications</a>
                        <a href="{{ route('editeur.favoris') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">Mes favoris</a>
                        <form method="POST" action="{{ route('editeur.deconnexion') }}">
                            @csrf
                            <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">Déconnexion</button>
                        </form>
                    </div>
                </div>
            @else
                {{-- Dropdown "Se connecter" / "S'inscrire" (demande client,
                17/11/2026) — même pattern que "Mon compte" ci-dessus. --}}
                <button
                    type="button"
                    @click="accountOpen = !accountOpen"
                    @mouseenter="accountOpen = true"
                    class="inline-flex items-center gap-1 rounded-full border border-ink-200 px-2.5 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-50 2xl:px-3"
                    :aria-expanded="accountOpen.toString()"
                    aria-label="Se connecter"
                >
                    <svg class="h-5 w-5 shrink-0 2xl:hidden" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 9a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm-6.5 8a6.5 6.5 0 1113 0 .75.75 0 01-.75.75h-11.5A.75.75 0 013.5 17z" clip-rule="evenodd" />
                    </svg>
                    <span class="hidden 2xl:inline">Se connecter</span>
                    <svg class="hidden h-4 w-4 shrink-0 transition-transform 2xl:block" :class="{ 'rotate-180': accountOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div x-show="accountOpen" x-transition x-cloak class="absolute right-0 top-full w-56 pt-1">
                    <div class="rounded-xl border border-ink-100 bg-white p-2 shadow-lg">
                        <a href="{{ route('editeur.connexion') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">Se connecter</a>
                        <a href="{{ route('editeur.inscription.libre') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700">S'inscrire</a>
                    </div>
                </div>
            @endauth
        </div>

        <button
            type="button"
            @click="mobileOpen = !mobileOpen"
            class="inline-flex items-center justify-center rounded-lg p-2 text-ink-700 hover:bg-ink-50 nav:hidden"
            :aria-expanded="mobileOpen.toString()"
            aria-label="Ouvrir le menu"
        >
            <svg x-show="!mobileOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
            <svg x-show="mobileOpen" x-cloak class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Retour client (04/12/2026) : menu devenu trop long, les entrées du
    bas (favoris, connexion...) étaient hors écran et inatteignables. Le
    header étant `sticky` (pas `fixed`), un menu plus haut que le viewport
    restant pousse la suite de la page mais ne garantit pas que le
    navigateur scrolle jusqu'en bas tout seul — on borne donc explicitement
    la hauteur du panneau à l'espace visible sous l'entête (h-16 = 4rem) et
    on le rend défilable lui-même. --}}
    <nav x-show="mobileOpen" x-cloak x-transition class="max-h-[calc(100vh-4rem)] overflow-y-auto overscroll-contain border-t border-ink-100 px-4 pb-4 nav:hidden" aria-label="Navigation mobile">
        <a href="{{ route('recherche.index') }}" class="mt-3 block rounded-lg px-3 py-2 text-sm font-medium text-ink-700 hover:bg-brand-50">Rechercher</a>
        <div class="my-2 border-t border-ink-100"></div>
        <p class="px-3 text-xs font-semibold uppercase tracking-wide text-ink-400">Annuaire</p>
        @foreach ($annuaireNav as $item)
            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">{{ $item['label'] }}</a>
        @endforeach
        <div class="my-2 border-t border-ink-100"></div>
        <p class="px-3 text-xs font-semibold uppercase tracking-wide text-ink-400">Cinéma</p>
        @foreach ($cinemaNav as $item)
            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">{{ $item['label'] }}</a>
        @endforeach
        <div class="my-2 border-t border-ink-100"></div>
        @foreach ($primaryNav as $item)
            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-700 hover:bg-brand-50">{{ $item['label'] }}</a>
        @endforeach
        <div class="my-2 border-t border-ink-100"></div>
        <p class="px-3 text-xs font-semibold uppercase tracking-wide text-ink-400">Publier</p>
        @foreach ($publishNav as $item)
            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">{{ $item['label'] }}</a>
        @endforeach
        <div class="my-2 border-t border-ink-100"></div>
        <p class="px-3 text-xs font-semibold uppercase tracking-wide text-ink-400">Mon compte</p>
        @auth('editor')
            <a href="{{ route('editeur.mes-publications') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">Mes publications</a>
            <a href="{{ route('editeur.favoris') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">Mes favoris</a>
            <form method="POST" action="{{ route('editeur.deconnexion') }}">
                @csrf
                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-ink-700 hover:bg-brand-50">Déconnexion</button>
            </form>
        @else
            <a href="{{ route('editeur.connexion') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">Se connecter</a>
            <a href="{{ route('editeur.inscription.libre') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-brand-50">S'inscrire</a>
        @endauth
    </nav>
</header>
