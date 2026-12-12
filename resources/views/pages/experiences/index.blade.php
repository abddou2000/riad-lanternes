@php $imgs = ['hammam', 'petitdej', 'terrasse', 'atlas']; @endphp
<x-layouts.lanternes :title="__('Expériences')" :description="__('Hammam privé, cuisine, dîner sur la terrasse, excursions : les heures douces du riad.')">
<x-lanternes.page-hero :kick="__('Pendant le séjour')" image="hammam" :title="__('Les heures douces.')" :crumbs="[__('Expériences') => null]">
  <x-slot:lead>{{ __('À réserver avec votre chambre ou sur place, auprès de la réception.') }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap x-list">
  @foreach($experiences as $i => $x)
    <a class="x-card" href="{{ lroute('experiences.show', $x) }}">
      <div class="x-im"><x-lanternes.media-img :media="$x->getFirstMedia('photo')" :fallback="$imgs[$i % 4]" :alt="$x->title" sizes="(max-width:900px) 100vw, 50vw" /></div>
      <div style="display:grid;gap:12px">
        <p class="kick">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</p>
        <h2>{{ $x->title }}</h2>
        <p class="x-m">{{ $x->durationText() }} · {{ $x->price()->format() }} {{ $x->price_unit->label() }}</p>
        <p>{{ $x->summary }}</p>
        <span class="acc" style="font-weight:600">{{ __('En savoir plus →') }}</span>
      </div>
    </a>
  @endforeach
</div></section>
</x-layouts.lanternes>
