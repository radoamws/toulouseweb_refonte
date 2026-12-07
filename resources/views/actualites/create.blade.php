<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Actualités', 'href' => '/actualites'], ['label' => 'Proposer une actualité']]" />

        <h1 class="font-heading text-3xl font-bold text-ink-900">Proposer une actualité</h1>
        <p class="mt-2 text-ink-600">
            Votre proposition sera vérifiée par notre équipe avant publication — comptez généralement moins de 24h.
        </p>

        <form method="POST" action="{{ route('actualites.store') }}" enctype="multipart/form-data" class="mt-8 space-y-5">
            @csrf

            <x-ui.form-errors />

            {{-- Honeypot anti-spam : invisible pour un humain, un bot le remplit souvent --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="url_verification">Laisser vide</label>
                <input type="text" name="url_verification" id="url_verification" tabindex="-1" autocomplete="off">
            </div>

            <div>
                <label for="category_id" class="block text-sm font-medium text-ink-700">Catégorie *</label>
                <select name="category_id" id="category_id" required
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <option value="">Choisir…</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <x-ui.field-error name="category_id" />
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-ink-700">Titre *</label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <x-ui.field-error name="title" />
            </div>

            <div>
                <label for="excerpt" class="block text-sm font-medium text-ink-700">Résumé court</label>
                <input type="text" name="excerpt" id="excerpt" value="{{ old('excerpt') }}" maxlength="255"
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <x-ui.field-error name="excerpt" />
            </div>

            <div>
                <label for="body" class="block text-sm font-medium text-ink-700">Texte de l'actualité *</label>
                <textarea name="body" id="body" rows="8" required
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">{{ old('body') }}</textarea>
                <x-ui.field-error name="body" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-ink-700">Date début de parution *</label>
                    <input type="date" name="start_date" id="start_date" required value="{{ old('start_date') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="start_date" />
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-ink-700">Date de fin de parution *</label>
                    <input type="date" name="end_date" id="end_date" required value="{{ old('end_date') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="end_date" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="schedule" class="block text-sm font-medium text-ink-700">Horaire</label>
                    <input type="text" name="schedule" id="schedule" value="{{ old('schedule') }}" placeholder="Ex. 14h-18h"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="schedule" />
                </div>
                <div>
                    <label for="address" class="block text-sm font-medium text-ink-700">Adresse</label>
                    <input type="text" name="address" id="address" value="{{ old('address') }}"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="address" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="price" class="block text-sm font-medium text-ink-700">Tarif</label>
                    <input type="text" name="price" id="price" value="{{ old('price') }}" placeholder="Gratuit, 12€…"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="price" />
                </div>
                <div>
                    <label for="website" class="block text-sm font-medium text-ink-700">Site web</label>
                    <input type="url" name="website" id="website" value="{{ old('website') }}" placeholder="https://"
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <x-ui.field-error name="website" />
                </div>
            </div>

            <div>
                <label for="image" class="block text-sm font-medium text-ink-700">Photo (facultatif)</label>
                <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp"
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-ink-500">JPEG, PNG ou WEBP, 4 Mo maximum.</p>
                <x-ui.field-error name="image" />
            </div>

            <div>
                <label for="submitter_email" class="block text-sm font-medium text-ink-700">Votre email *</label>
                <input type="email" name="submitter_email" id="submitter_email" required value="{{ old('submitter_email', auth('editor')->user()?->email) }}"
                    class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-ink-500">Non publié — sert uniquement à notre équipe pour vous recontacter si besoin.</p>
                <x-ui.field-error name="submitter_email" />
            </div>

            <x-ui.recaptcha-widget />

            <x-ui.button type="submit" variant="primary" size="lg">Envoyer ma proposition</x-ui.button>
        </form>
    </div>
</x-layouts.app>
