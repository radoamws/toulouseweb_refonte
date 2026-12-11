<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="font-heading text-2xl font-bold text-ink-900 sm:text-3xl">Recherche</h1>
        <p class="mt-2 text-ink-600">Actualités, agenda, annuaire et petites annonces : tout le contenu de ToulouseWeb en une seule recherche.</p>

        <form method="GET" action="{{ route('recherche.index') }}" class="mt-6 flex gap-2">
            <label for="recherche-q" class="sr-only">Rechercher</label>
            <input
                type="search" name="q" id="recherche-q" value="{{ $q }}"
                placeholder="Ex : brocante, restaurant italien, location studio…"
                class="w-full rounded-full border border-ink-200 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"
            >
            <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                Rechercher
            </button>
        </form>

        @if (session('status'))
            <p class="mt-4 rounded-lg bg-green-100 px-4 py-2 text-sm font-medium text-green-800">{{ session('status') }}</p>
        @endif

        @if ($q !== '')
            {{-- Filtre par type (audit UX, 11/12/2026) : la recherche mélangeait
            jusqu'ici actualités/agenda/annuaire/annonces sans distinction,
            rendant difficile de ne consulter qu'une seule section. --}}
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('recherche.index', ['q' => $q]) }}"
                   class="rounded-full px-4 py-1.5 text-sm font-medium transition {{ $type === null ? 'bg-brand-600 text-white' : 'bg-ink-100 text-ink-600 hover:bg-ink-200' }}">
                    Tout
                </a>
                @foreach (\App\Services\Search\UnifiedSearchService::TYPES as $typeKey => $typeLabel)
                    <a href="{{ route('recherche.index', ['q' => $q, 'type' => $typeKey]) }}"
                       class="rounded-full px-4 py-1.5 text-sm font-medium transition {{ $type === $typeKey ? 'bg-brand-600 text-white' : 'bg-ink-100 text-ink-600 hover:bg-ink-200' }}">
                        {{ $typeLabel }}
                    </a>
                @endforeach
            </div>

            <div class="mt-5">
                @if ($results->isEmpty())
                    <p class="text-ink-500">Aucun résultat pour « {{ $q }} ».</p>
                @else
                    <p class="text-sm text-ink-500">{{ $results->count() }} résultat(s) pour « {{ $q }} »</p>

                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($results as $item)
                            <x-ui.card
                                :href="$item['url']"
                                :image="$item['image']"
                                :eyebrow="$item['type_label']"
                                :title="$item['title']"
                                :meta="$item['date']?->translatedFormat('d F Y')"
                            />
                        @endforeach
                    </div>
                @endif

                {{-- Alerte email (chantier "optimisations" du 26/11/2026, voir
                App\Console\Commands\SendSearchAlerts) — proposée quelle que soit
                l'issue de la recherche (y compris 0 résultat aujourd'hui, le but
                étant justement d'être prévenu d'un futur contenu correspondant). --}}
                <div class="mt-10 rounded-2xl border border-ink-100 bg-ink-50 p-6">
                    <h2 class="font-heading text-lg font-semibold text-ink-900">Soyez alerté(e) des nouveautés</h2>
                    <p class="mt-1 text-sm text-ink-600">Recevez un email dès qu'un nouveau contenu correspond à « {{ $q }} ».</p>

                    <form method="POST" action="{{ route('recherche.alerte.store') }}" class="mt-4 flex flex-col gap-3">
                        @csrf
                        <input type="hidden" name="query" value="{{ $q }}">
                        <div class="absolute -left-[9999px]" aria-hidden="true">
                            <label for="alerte-website">Laisser vide</label>
                            <input type="text" name="website" id="alerte-website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <label for="alerte-email" class="sr-only">Adresse email</label>
                            <input
                                type="email" name="email" id="alerte-email" required placeholder="votre@email.fr"
                                class="w-full flex-1 rounded-full border border-ink-200 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"
                            >
                            <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                                M'alerter
                            </button>
                        </div>
                        <x-ui.recaptcha-widget />
                    </form>
                    <x-ui.field-error name="email" />
                    <div class="mt-3 max-w-md">
                        <x-ui.form-errors />
                    </div>
                    <p class="mt-3 text-xs text-ink-400">Désinscription possible à tout moment en un clic.</p>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
