@props(['room', 'href' => null, 'sizes' => '(max-width:900px) 78vw, 30vw', 'badge' => null])
@php /** @var \App\Models\Room $room */ @endphp
<{{ $href ? 'a' : 'article' }} class="rc" @if($href) href="{{ $href }}" @endif>
  <div class="rc-im">
    <x-lanternes.media-img :media="$room->getFirstMedia('photos')" :alt="$room->photo_alt ?? $room->name" :sizes="$sizes" style="object-position:{{ $room->photo_position }}" />
    @if($room->name_ar)<span class="rc-ar" lang="ar" aria-hidden="true">{{ $room->name_ar }}</span>@endif
    @if($badge)<span class="rc-badge">{{ $badge }}</span>@endif
  </div>
  <h3>{{ $room->name }}<small>{{ __('dès') }} {{ $room->basePrice()->format() }}</small></h3>
  <p>{{ $room->type }}@if($room->surface_m2) · {{ $room->surface_m2 }} m²@endif @if($room->bed_setup)· {{ $room->bed_setup }}@endif. {{ $room->short_description }}</p>
  {{ $slot }}
</{{ $href ? 'a' : 'article' }}>
