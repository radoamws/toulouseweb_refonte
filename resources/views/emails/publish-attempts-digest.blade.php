<x-mail::message>
# Formulaires de dépôt — {{ now()->translatedFormat('d F Y') }}

Visites de la page "Publier" vs. soumissions reçues, dernières 24h :

<x-mail::table>
| Formulaire | Visites | Publiées | Échouées |
| :--------- | ------: | -------: | -------: |
@foreach ($funnel as $row)
| {{ $row['label'] }} | {{ $row['visits'] }} | {{ $row['succeeded'] }} | {{ $row['failed'] }} |
@endforeach
</x-mail::table>

@if ($failedAttempts->isEmpty())
Aucune soumission échouée au cours des dernières 24h.
@else
Détail des {{ $failedAttempts->count() }} soumission(s) échouée(s) :

<x-mail::table>
| Heure | Formulaire | Email | Détail |
| :---- | :--------- | :---- | :----- |
@foreach ($failedAttempts as $attempt)
| {{ $attempt->created_at->format('d/m H:i') }} | {{ $attempt->entityTypeLabel() }} | {{ $attempt->email ?? '—' }} | {{ $attempt->note ?: '—' }} |
@endforeach
</x-mail::table>
@endif

Récapitulatif technique automatique — non transmis à l'équipe commerciale.
</x-mail::message>
