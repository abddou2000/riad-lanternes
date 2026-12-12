@php /** @var \App\Models\Room $room */ $photos = $room->getMedia('photos'); @endphp
<x-layouts.lanternes :title="$room->name.' · '.$room->type" :description="$room->short_description" :og-image="$photos->first()?->getUrl('l')">
<x-slot:head>
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'HotelRoom', 'name' => $room->name, 'description' => $room->short_description,
    'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => $room->max_guests],
    'floorSize' => $room->surface_m2 ? ['@type' => 'QuantitativeValue', 'value' => $room->surface_m2, 'unitCode' => 'MTK'] : null,
    'bed' => $room->bed_setup,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</x-slot:head>
<x-lanternes.page-hero :kick="$room->type" :media="$photos->first()" :title="$room->name" :crumbs="[__('Chambres') => lroute('rooms.index'), $room->name => null]" :plain="true">
  @if($room->name_ar)<p class="kick" lang="ar" style="font-size:1.6rem;letter-spacing:0;color:var(--acc)">{{ $room->name_ar }}</p>@endif
</x-lanternes.page-hero>

<section class="sec"><div class="wrap room-top">
  <div class="gallery" data-gallery>
    <div class="g-main">
      <x-lanternes.media-img :media="$photos->first()" :alt="$room->photo_alt ?? $room->name" sizes="(max-width:900px) 100vw, 55vw" :lazy="false" data-gallery-main style="object-position:{{ $room->photo_position }}" />
    </div>
    @if($photos->count() > 1)
    <div class="g-thumbs">
      @foreach($photos as $i => $m)
        <button type="button" data-gallery-thumb aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" data-src="{{ $m->getUrl('l') }}" data-srcset="{{ $m->getUrl('s') }} 800w, {{ $m->getUrl('l') }} 1600w" data-alt="{{ $room->name }}, {{ __('photo') }} {{ $i + 1 }}">
          <img src="{{ $m->getUrl('s') }}" alt="" loading="lazy"><span class="sr">{{ __('Photo') }} {{ $i + 1 }}</span>
        </button>
      @endforeach
    </div>
    @endif
  </div>

  <div class="room-side">
    <p class="price-big">{{ $room->basePrice()->format() }} <small>{{ __('/ nuit pour deux, petit-déjeuner inclus') }}</small></p>
    <p class="muted" style="font-size:1.1rem">{{ $room->description ?? $room->short_description }}</p>
    <div class="facts">
      @if($room->surface_m2)<div><b>{{ $room->surface_m2 }} m²</b><span>{{ __('surface') }}</span></div>@endif
      <div><b>{{ $room->max_guests }}</b><span>{{ trans_choice('personne au plus|personnes au plus', $room->max_guests) }}</span></div>
      @if($room->bed_setup)<div><b style="font-size:1.25rem">{{ ucfirst($room->bed_setup) }}</b><span>{{ __('literie') }}</span></div>@endif
      <div><b>{{ $room->activeUnits->count() }}</b><span>{{ trans_choice('chambre de ce type|chambres de ce type', $room->activeUnits->count()) }}</span></div>
    </div>
    @if($room->amenities->isNotEmpty())
      <ul class="chips">@foreach($room->amenities as $a)<li>{{ $a->name }}</li>@endforeach</ul>
    @endif
    <div class="panel">
      <h2>{{ __('Vos dates') }}</h2>
      <x-lanternes.quick-book :rooms="collect([$room])" :selected="$room->slug" />
    </div>
  </div>
</div></section>

@if($others->isNotEmpty())
<section class="sec sec--alt"><div class="wrap">
  <div class="sec-head"><h2 data-split>{{ __('Les autres') }} <em>{{ __('portes.') }}</em></h2><a class="btn btn--ghost" href="{{ lroute('rooms.index') }}">{{ __('Toutes les chambres') }}</a></div>
  <div class="r-grid">@foreach($others as $o)<x-lanternes.room-card :room="$o" :href="lroute('rooms.show', $o)" sizes="(max-width:900px) 90vw, 30vw" />@endforeach</div>
</div></section>
@endif
</x-layouts.lanternes>
