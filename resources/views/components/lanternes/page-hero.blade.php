@props(['title' => '', 'kick' => null, 'image' => 'nuit', 'media' => null, 'crumbs' => [], 'plain' => false])
<section class="p-hero @if($plain) p-hero--plain @endif" aria-labelledby="p-h1">
  @if($media)
    <x-lanternes.media-img :media="$media" alt="" :lazy="false" :priority="true" />
  @else
    <x-lanternes.static-img :name="$image" alt="" :lazy="false" :priority="true" />
  @endif
  <div class="wrap">
    @if($crumbs)
      <p class="crumbs"><a href="{{ lroute('home') }}">{{ __('Accueil') }}</a>@foreach($crumbs as $label => $url) · @if($url)<a href="{{ $url }}">{{ $label }}</a>@else{{ $label }}@endif @endforeach</p>
    @endif
    @if($kick)<p class="kick">{{ $kick }}</p>@endif
    <h1 id="p-h1" data-split="chars" data-now=".15">{{ $title }}</h1>
    @isset($lead)<p class="lead">{{ $lead }}</p>@endisset
    {{ $slot }}
  </div>
</section>
