@php $s = app(\App\Support\Settings::class); @endphp
<x-layouts.lanternes :title="__('Infos pratiques')" :description="__('Accès, horaires, paiement, enfants : tout ce qu\'il faut savoir avant de venir.')">
<x-lanternes.page-hero :kick="__('Infos pratiques')" image="patio" :title="__('Avant de venir.')" :crumbs="[__('Infos') => null]" :plain="true" />
<section class="faq-s"><div class="wrap">
  <div>
    <dl class="recap">
      <div><dt>{{ __('Arrivée') }}</dt><dd>{{ __('dès') }} {{ str_replace(':00', ' h', $s->string('check_in_from')) }}</dd></div>
      <div><dt>{{ __('Départ') }}</dt><dd>{{ __('avant') }} {{ str_replace(':00', ' h', $s->string('check_out_until')) }}</dd></div>
      <div><dt>{{ __('Réception') }}</dt><dd>{{ $s->string('reception_hours') }}</dd></div>
      <div><dt>{{ __('Annulation') }}</dt><dd>{{ $s->string('cancellation_policy') }}</dd></div>
    </dl>
    <div class="map-facade" data-lat="{{ $s->string('map_lat') }}" data-lng="{{ $s->string('map_lng') }}" data-title="{{ __('Plan d\'accès') }}"><button type="button">{{ __('Afficher le plan Google Maps') }}</button></div>
  </div>
  <div class="faq">@foreach($faqs as $f)<details><summary>{{ $f->question }}</summary><p>{{ $f->answer }}</p></details>@endforeach</div>
</div></section>
</x-layouts.lanternes>
