@php /** @var \App\Models\Experience $experience */ @endphp
<x-layouts.lanternes :title="$experience->title" :description="$experience->summary">
<x-lanternes.page-hero :kick="__('Expérience')" :media="$experience->getFirstMedia('photo')" :title="$experience->title" :crumbs="[__('Expériences') => lroute('experiences.index'), $experience->title => null]">
  <x-slot:lead>{{ $experience->durationText() }} · {{ $experience->price()->format() }} {{ $experience->price_unit->label() }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap room-top">
  <div class="prose" style="font-size:1.1rem">
    @foreach(preg_split('/\n{2,}/', (string) ($experience->description ?? $experience->summary)) as $para)<p>{{ $para }}</p>@endforeach
  </div>
  <div class="room-side panel">
    <h2>{{ __('Réserver') }}</h2>
    <p class="muted">{{ __('Ajoutez cette expérience au moment de réserver votre chambre, ou demandez-la à la réception pendant le séjour.') }}</p>
    @if($experience->max_people)<p class="muted">{{ __('Jusqu\'à :n personnes.', ['n' => $experience->max_people]) }}</p>@endif
    <a class="btn btn--primary" href="{{ lroute('booking.search') }}">{{ __('Vérifier mes dates') }}</a>
  </div>
</div></section>
</x-layouts.lanternes>
