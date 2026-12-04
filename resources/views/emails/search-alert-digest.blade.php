<x-mail::message>
# Nouveautés pour « {{ $alert->query }} »

Voici ce qui vient d'être publié sur ToulouseWeb et correspond à votre alerte :

<ul>
@foreach ($items as $item)
<li>
<strong>{{ $item['type_label'] }} — <a href="{{ $item['url'] }}">{{ $item['title'] }}</a></strong>
@if ($item['excerpt'])
<br>{{ $item['excerpt'] }}
@endif
</li>
@endforeach
</ul>

---

<p style="font-size:12px;color:#94a3b8;">
Vous recevez cet email car vous avez activé une alerte sur ToulouseWeb pour « {{ $alert->query }} ».
<a href="{{ $unsubscribeUrl }}">Se désinscrire de cette alerte</a>
</p>
</x-mail::message>
