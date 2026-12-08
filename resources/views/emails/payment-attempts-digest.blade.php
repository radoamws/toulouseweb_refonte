<x-mail::message>
# Tentatives de paiement Stripe — {{ now()->translatedFormat('d F Y') }}

@if ($attempts->isEmpty())
Aucune tentative de paiement au cours des dernières 24h.
@else
{{ $attempts->count() }} évènement(s) au cours des dernières 24h :

<x-mail::table>
| Heure | Fiche | Email | Origine | Statut | Détail |
| :---- | :---- | :---- | :------ | :----- | :----- |
@foreach ($attempts as $attempt)
| {{ $attempt->created_at->format('d/m H:i') }} | {{ $attempt->listing_title ?? '—' }} | {{ $attempt->email ?? '—' }} | {{ $attempt->originLabel() }} | {{ $attempt->statusLabel() }} | {{ $attempt->note ?: '—' }} |
@endforeach
</x-mail::table>
@endif

Récapitulatif technique automatique (session Stripe, erreurs API, webhook) — non transmis à l'équipe commerciale.
</x-mail::message>
