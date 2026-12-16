@php /** @var \Illuminate\Support\Collection<int, \App\Models\GalleryPhoto> $photos */ @endphp
<x-layouts.lanternes :title="__('Galerie photos')" :description="__('Le patio, les chambres, la terrasse, le hammam et la médina : la maison en :n photos.', ['n' => $photos->count()])">
<x-lanternes.page-hero :kick="__('La maison en images')" image="patio" :title="__('Galerie')" :crumbs="[__('Galerie') => null]">
  <x-slot:lead>{{ __(':n photos, de l\'aube aux lanternes du soir. Touchez une photo pour l\'agrandir.', ['n' => $photos->count()]) }}</x-slot:lead>
</x-lanternes.page-hero>

<section class="sec gal-s" aria-label="{{ __('Photos') }}"><div class="wrap">
  @if($photos->isEmpty())
    <p class="gal-empty">{{ __('La galerie arrive bientôt.') }}</p>
  @else
    @if($categories->count() > 1)
    <div class="gal-filters" role="group" aria-label="{{ __('Filtrer par rubrique') }}" data-gal-filters>
      <button type="button" aria-pressed="true" data-cat="">{{ __('Tout') }} <span>{{ $photos->count() }}</span></button>
      @foreach($categories as $c)
        <button type="button" aria-pressed="false" data-cat="{{ $c->value }}">{{ $c->label() }} <span>{{ $photos->where('category', $c)->count() }}</span></button>
      @endforeach
    </div>
    @endif
    <p class="sr" aria-live="polite" data-gal-status></p>
    <ul class="gal" data-gal>
      @foreach($photos as $i => $p)
        @php
          $m = $p->getFirstMedia('photo');
          $l = $m->hasGeneratedConversion('l') ? $m->getUrl('l') : $m->getUrl();
          $sm = $m->hasGeneratedConversion('s') ? $m->getUrl('s') : $l;
          $w = (int) ($m->getCustomProperty('width') ?: 0); $h = (int) ($m->getCustomProperty('height') ?: 0);
        @endphp
        <li data-cat="{{ $p->category->value }}">
          <button type="button" class="gal-it" data-full="{{ $l }}" data-caption="{{ $p->title }}" data-cat-label="{{ $p->category->label() }}" aria-label="{{ __('Agrandir : :alt', ['alt' => $p->altText()]) }}">
            <img src="{{ $sm }}" alt="{{ $p->altText() }}" @if($w && $h) width="{{ $w }}" height="{{ $h }}" @endif @if($i < 6) fetchpriority="high" @else loading="lazy" @endif decoding="async">
            @if($p->title)<span class="gal-cap" aria-hidden="true">{{ $p->title }}</span>@endif
          </button>
        </li>
      @endforeach
    </ul>
  @endif
</div></section>

<dialog class="lb" data-lb aria-label="{{ __('Photo agrandie') }}">
  <figure><img alt="" data-lb-img><figcaption><span data-lb-cap></span> <span class="lb-n" data-lb-n></span></figcaption></figure>
  <button type="button" class="lb-x" data-lb-close aria-label="{{ __('Fermer') }}">&times;</button>
  <button type="button" class="lb-p" data-lb-prev aria-label="{{ __('Photo précédente') }}">&#8249;</button>
  <button type="button" class="lb-nx" data-lb-next aria-label="{{ __('Photo suivante') }}">&#8250;</button>
</dialog>

<section class="cta-s sec--alt sec"><div class="wrap" style="text-align:center">
  <h2>{{ __('Envie d\'y être ?') }}</h2>
  <p style="margin:14px auto 26px;max-width:46ch">{{ __('Vérifiez vos dates : la réponse est immédiate, sans frais de réservation.') }}</p>
  <a class="btn btn--primary" href="{{ lroute('booking.search') }}">{{ __('Vérifier mes dates') }}</a>
</div></section>
</x-layouts.lanternes>
