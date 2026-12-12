@php $s = app(\App\Support\Settings::class); @endphp
<x-layouts.lanternes :title="__('Explorer la médina')" :description="__('Souks, Jemaa el-Fna, Jardin Secret : tout est à pied depuis le riad.')">
<x-lanternes.page-hero :kick="__('L\'adresse')" image="derb" :title="__('La médina, à pied.')" :crumbs="[__('Explorer') => null]">
  <x-slot:lead>{{ $s->string('medina_intro') }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap explore">
  <ul class="places">
    @foreach($places as $p)
      <li data-k="{{ $p->key }}">
        <span>@if($p->category)<span class="pl-c">{{ $p->category }}</span>@endif<span class="pl-n">@if($p->map_url)<a href="{{ $p->map_url }}" target="_blank" rel="noopener">{{ $p->name }}</a>@else{{ $p->name }}@endif</span>
          @if($p->description)<span class="pl-d">{{ $p->description }}</span>@endif</span>
        <span class="pl-t"><b>{{ $p->travel_minutes }} min</b> {{ $p->travel_mode->label() }}</span>
      </li>
    @endforeach
  </ul>
  <div class="map-facade" data-lat="{{ $s->string('map_lat') }}" data-lng="{{ $s->string('map_lng') }}" data-title="{{ __('Plan d\'accès au :riad', ['riad' => $s->string('riad_name')]) }}"><button type="button">{{ __('Afficher le plan Google Maps') }}</button></div>
</div></section>
</x-layouts.lanternes>
