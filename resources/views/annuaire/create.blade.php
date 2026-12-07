<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Annuaire', 'href' => '/annuaire'], ['label' => 'Ajouter mon établissement']]" />

        <h1 class="font-heading text-3xl font-bold text-ink-900">Ajouter mon établissement</h1>
        <p class="mt-2 text-ink-600">
            Votre fiche sera vérifiée par notre équipe avant publication — comptez généralement moins de 24h,
            quelle que soit la formule choisie ci-dessous.
        </p>

        <form method="POST" action="{{ route('annuaire.store') }}" enctype="multipart/form-data" class="mt-8 space-y-5"
            x-data="{ tier: '{{ old('tier', 'free') }}' }">
            @csrf

            <x-ui.form-errors />

            {{-- Honeypot anti-spam : invisible pour un humain, un bot le remplit souvent --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="url_verification">Laisser vide</label>
                <input type="text" name="url_verification" id="url_verification" tabindex="-1" autocomplete="off">
            </div>

            {{-- Comparatif gratuit/payant rendu plus explicite (demande
            client, 24/11/2026, voir TECHNICAL_DOCUMENTATION.md §83) : avant,
            la formule gratuite ne donnait AUCUN aperçu des options payantes.
            Désormais les deux formules profitent des mêmes options (photo,
            description, site web, réservation) — la différence réelle entre
            les deux apparaît dans l'encart sous le formulaire, une fois une
            formule sélectionnée. --}}
            <fieldset>
                <legend class="block text-sm font-medium text-ink-700">Formule *</legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-ink-200 p-4 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="tier" value="free" x-model="tier" class="mt-1" @checked(old('tier', 'free') === 'free')>
                        <span>
                            <span class="block text-sm font-medium text-ink-900">Gratuite</span>
                            <span class="block text-xs text-ink-500">Fiche complète (photo, description, site web, réservation) offerte pendant 3 mois, puis fiche simplifiée (nom, coordonnées, adresse) sauf passage en formule payante.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-ink-200 p-4 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="tier" value="paid" x-model="tier" class="mt-1" @checked(old('tier') === 'paid')>
                        <span>
                            <span class="block text-sm font-medium text-ink-900">Payante — 100€ / an</span>
                            <span class="block text-xs text-ink-500">Fiche complète + référencement boosté tant que l'abonnement est actif : remonte en tête des résultats de recherche de l'annuaire, devant les fiches gratuites.</span>
                        </span>
                    </label>
                </div>
                <x-ui.field-error name="tier" />
            </fieldset>

            <div>
                <label for="category_id" class="block text-sm font-medium text-ink-700">Catégorie *</label>
                <select name="category_id" id="category_id" required
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="">Choisir…</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>
                            {{ str_repeat('— ', $cat->level) }}{{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                <x-ui.field-error name="category_id" />
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-ink-700">Nom de l'établissement *</label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <x-ui.field-error name="title" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="address" class="block text-sm font-medium text-ink-700">Adresse</label>
                    <input type="text" name="address" id="address" value="{{ old('address') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="address" />
                </div>
                <div>
                    <label for="city" class="block text-sm font-medium text-ink-700">Ville</label>
                    <input type="text" name="city" id="city" value="{{ old('city') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="city" />
                </div>
                <div>
                    <label for="postal_code" class="block text-sm font-medium text-ink-700">Code postal</label>
                    <input type="text" name="postal_code" id="postal_code" value="{{ old('postal_code') }}" maxlength="10"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="postal_code" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="phone" class="block text-sm font-medium text-ink-700">Téléphone</label>
                    <input type="tel" name="phone" id="phone" value="{{ old('phone') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="phone" />
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-ink-700">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email', auth('editor')->user()?->email) }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="email" />
                </div>
            </div>

            {{-- Champs de la fiche "complète" — désormais communs aux deux
            formules (demande client, 24/11/2026, voir
            TECHNICAL_DOCUMENTATION.md §83) : la formule gratuite en profite
            aussi, temporairement (voir l'encart ci-dessous). Toujours
            envoyés/acceptés quelle que soit la formule (voir
            ListingController::store()). --}}
            <div class="space-y-5 rounded-lg border border-brand-100 bg-brand-50/40 p-4">
                <p class="text-sm font-medium text-ink-700">Contenu de la fiche complète</p>

                <div x-show="tier === 'free'" x-cloak class="rounded-lg border border-brand-200 bg-white p-4 text-sm text-ink-700">
                    <p>
                        <strong>Offert pendant 3 mois</strong>, sans engagement ni carte bancaire : votre fiche profite
                        tout de suite de la photo, de la description et du site web ci-dessous.
                    </p>
                    <p class="mt-2">
                        Passé ce délai, ces options disparaissent de votre fiche (elle redevient une fiche simple)
                        sauf si vous passez à la formule payante avant — vous recevrez un rappel avant l'échéance.
                    </p>
                </div>

                <div x-show="tier === 'paid'" x-cloak class="rounded-lg border border-brand-200 bg-white p-4 text-sm text-ink-700">
                    <p>
                        <strong>Tarif : 100€ / an</strong> — votre fiche conserve ces options tant que l'abonnement
                        est actif ; un rappel vous est envoyé par email avant chaque échéance pour renouveler.
                    </p>
                    <p class="mt-2">
                        <strong>Référencement boosté :</strong> votre fiche remonte en tête des résultats de recherche
                        de l'annuaire, devant les fiches gratuites — et nous la soumettons à Google pour qu'elle
                        apparaisse rapidement dans ses résultats de recherche.
                    </p>
                    <p class="mt-2 text-xs text-ink-500">
                        Réglable tout de suite par carte bancaire (paiement sécurisé Stripe) dès l'envoi du
                        formulaire, ou plus tard depuis votre espace de gestion si vous préférez — dans les deux cas,
                        votre fiche est d'abord vérifiée par notre équipe comme indiqué plus haut.
                    </p>
                </div>

                <div>
                    <label for="logo" class="block text-sm font-medium text-ink-700">Photo / logo de l'établissement (facultatif)</label>
                    <input type="file" name="logo" id="logo" accept="image/jpeg,image/png,image/webp"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <p class="mt-1 text-xs text-ink-500">JPEG, PNG ou WEBP, 4 Mo maximum.</p>
                    <x-ui.field-error name="logo" />
                </div>

                <div>
                    <label for="short_description" class="block text-sm font-medium text-ink-700">Accroche</label>
                    <input type="text" name="short_description" id="short_description" value="{{ old('short_description') }}" maxlength="255"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="short_description" />
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-ink-700">Description</label>
                    <textarea name="description" id="description" rows="5"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">{{ old('description') }}</textarea>
                    <x-ui.field-error name="description" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="website" class="block text-sm font-medium text-ink-700">Site web</label>
                        <input type="url" name="website" id="website" value="{{ old('website') }}" placeholder="https://"
                            class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        <x-ui.field-error name="website" />
                    </div>
                    <div>
                        <label for="reservation_url" class="block text-sm font-medium text-ink-700">Lien de réservation</label>
                        <input type="url" name="reservation_url" id="reservation_url" value="{{ old('reservation_url') }}" placeholder="https://"
                            class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        <x-ui.field-error name="reservation_url" />
                    </div>
                </div>
            </div>

            <x-ui.recaptcha-widget />

            <x-ui.button type="submit" variant="primary" size="lg">Envoyer ma fiche</x-ui.button>
        </form>
    </div>
</x-layouts.app>
