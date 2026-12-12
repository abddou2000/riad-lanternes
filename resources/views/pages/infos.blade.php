@php $s = app(\App\Support\Settings::class); @endphp
<x-layouts.lanternes title="Infos pratiques" description="Accès, horaires, paiement, enfants : tout ce qu'il faut savoir avant de venir.">
<x-lanternes.page-hero kick="Infos pratiques" image="patio" :title="'Avant de venir.'" :crumbs="['Infos' => null]" :plain="true" />
<section class="faq-s"><div class="wrap">
  <div>
    <dl class="recap">
      <div><dt>Arrivée</dt><dd>dès {{ str_replace(':00', ' h', $s->string('check_in_from')) }}</dd></div>
      <div><dt>Départ</dt><dd>avant {{ str_replace(':00', ' h', $s->string('check_out_until')) }}</dd></div>
      <div><dt>Réception</dt><dd>{{ $s->string('reception_hours') }}</dd></div>
      <div><dt>Annulation</dt><dd>{{ $s->string('cancellation_policy') }}</dd></div>
    </dl>
    <div class="map-facade" data-lat="{{ $s->string('map_lat') }}" data-lng="{{ $s->string('map_lng') }}" data-title="Plan d'accès"><button type="button">Afficher le plan Google Maps</button></div>
  </div>
  <div class="faq">@foreach($faqs as $f)<details><summary>{{ $f->question }}</summary><p>{{ $f->answer }}</p></details>@endforeach</div>
</div></section>
</x-layouts.lanternes>
