@php
    /** @var \App\Support\Settings $s */
    $s = app(\App\Support\Settings::class);
    $riad = $s->string('riad_name');
    $count = $rooms->count();
    $words = app()->getLocale() === 'en'
        ? [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve']
        : [1 => 'Une', 2 => 'Deux', 3 => 'Trois', 4 => 'Quatre', 5 => 'Cinq', 6 => 'Six', 7 => 'Sept', 8 => 'Huit', 9 => 'Neuf', 10 => 'Dix', 11 => 'Onze', 12 => 'Douze'];
    $word = $words[$count] ?? (string) $count;
    $expImgs = ['hammam', 'petitdej', 'terrasse', 'atlas'];
@endphp
<x-layouts.lanternes :home="true">
<x-slot:head>
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'LodgingBusiness', 'name' => $riad,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s->string('address'), 'addressLocality' => $s->string('city'), 'addressCountry' => 'MA'],
    'telephone' => $s->string('phone'), 'email' => $s->string('email'), 'url' => url('/'),
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $s->string('map_lat'), 'longitude' => $s->string('map_lng')],
    'priceRange' => __('dès').' '.\App\Domain\Pricing\Money::mad((int) $rooms->min('base_price_cents'))->format(),
    'checkinTime' => $s->string('check_in_from'), 'checkoutTime' => $s->string('check_out_until'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</x-slot:head>

<section class="hero" aria-labelledby="h1">
 <x-lanternes.static-img name="nuit" class="ly dim" alt="" :lazy="false" :priority="true" w="1536" h="864" />
 <x-lanternes.static-img name="nuit" class="ly lit" :alt="__('Le patio la nuit, éclairé par les lanternes en laiton')" :lazy="false" :priority="true" w="1536" h="864" />
 <canvas aria-hidden="true"></canvas><div class="shade"></div><span class="lamp" aria-hidden="true"></span>
 <div class="h-in"><p class="kick">{{ $riad }} · {{ $s->string('district') }}, {{ $s->string('city') }}</p>
  <h1 id="h1" data-split="chars" data-now=".2">{{ $s->string('hero_title') }} <em>{{ $s->string('hero_title_em') }}</em></h1>
  <p class="lead">{{ $s->string('hero_lead') }}</p>
  <div class="ctas"><a class="btn btn--primary" data-magnetic href="#reserver">{{ __('Vérifier mes dates') }}</a><a class="btn btn--ghost" href="#chambres">{{ __('Voir les chambres') }}</a></div></div>
 <p class="hint" aria-hidden="true">{{ __('Promenez la lanterne') }}</p>
</section>

<section class="intro" aria-labelledby="in-t"><div class="wrap">
 <figure class="in-fig"><span class="in-arch"><img src="{{ asset('images/lanternes/patio.webp') }}" srcset="{{ asset('images/lanternes/patio-s.webp') }} 800w, {{ asset('images/lanternes/patio.webp') }} 1600w" sizes="(max-width:900px) 100vw, 45vw" width="1600" height="2000" loading="lazy" decoding="async" alt="{{ __('Le patio du riad, ses arcs et son oranger') }}"></span><figcaption>{{ __('Le patio, au cœur de la maison') }}</figcaption></figure>
 <div class="in-txt"><p class="kick">{{ __('La maison') }}</p><h2 id="in-t" data-split>{{ $s->string('intro_title') }} <em>{{ $s->string('intro_title_em') }}</em></h2>
 <p class="big" data-split>{{ $s->string('intro_text') }} <span>{{ $s->string('intro_text_em') }}</span></p>
 <div class="stats"><div><b data-count="{{ $count }}">{{ $count }}</b><span>{{ __('chambres et suite') }}</span></div><div><b data-count="{{ (int) $s->get('minutes_to_square') }}">{{ (int) $s->get('minutes_to_square') }}</b><span>{{ __('min de Jemaa el-Fna') }}</span></div><div><b data-count="{{ $capacity }}">{{ $capacity }}</b><span>{{ __('hôtes au plus') }}</span></div></div></div>
</div></section>

<section class="rooms" id="chambres" aria-labelledby="ch-t">
 <div class="wrap r-head"><h2 id="ch-t" data-split>{{ __(':word chambres,', ['word' => $word]) }} <em>{{ __(':word lumières.', ['word' => mb_strtolower($word)]) }}</em></h2><p>{{ __('Prix par nuit pour deux, petit-déjeuner inclus. Faites défiler : chaque porte s\'éclaire.') }}</p></div>
 <div class="h-wrap"><div class="h-track">
  @foreach($rooms as $room)
    <x-lanternes.room-card :room="$room" :href="lroute('rooms.show', $room)" />
  @endforeach
  <div class="rc-end"><p>{{ __('Vous hésitez ? On vous conseille la chambre selon vos dates.') }}</p><a class="btn btn--primary" href="#reserver">{{ __('Demander conseil') }}</a></div>
 </div></div>
</section>

@if($experiences->isNotEmpty())
<section class="exp" id="experiences" aria-labelledby="ex-t"><div class="wrap">
 <div class="stick" aria-hidden="true">
  @foreach($experiences as $i => $x)
    <x-lanternes.media-img :media="$x->getFirstMedia('photo')" :fallback="$expImgs[$i % 4]" class="{{ $i === 0 ? 'on' : '' }}" alt="" sizes="50vw" data-k="x{{ $x->id }}" />
  @endforeach
 </div>
 <div><p class="kick">{{ __('Pendant le séjour') }}</p><h2 id="ex-t" data-split style="margin-bottom:40px">{{ __('Les heures') }} <em>{{ __('douces.') }}</em></h2>
  @foreach($experiences as $i => $x)
   <article class="x" data-k="x{{ $x->id }}">
    <x-lanternes.media-img :media="$x->getFirstMedia('photo')" :fallback="$expImgs[$i % 4]" class="x-img" :alt="$x->title" />
    <p class="kick">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</p>
    <h3><a href="{{ lroute('experiences.show', $x) }}" style="text-decoration:none">{{ $x->title }}</a></h3>
    <p class="x-m">{{ $x->durationText() }} · {{ $x->price()->format() }} {{ $x->price_unit->label() }}</p>
    <p>{{ $x->summary }}</p>
    @if($i === 1 && $breakfast)
      <p class="kick" style="margin-top:14px">{{ $breakfast->name }}</p>
      <ul class="bf">@foreach($breakfast->sections->flatMap->items->take(5) as $it)<li>{{ mb_strtolower(mb_substr($it->name, 0, 1)).mb_substr($it->name, 1) }}</li>@endforeach</ul>
    @endif
   </article>
  @endforeach
 </div>
</div></section>
@endif

<section class="medina-s" id="medina" aria-labelledby="md-t"><div class="wrap">
 <div><p class="kick">{{ __('L\'adresse') }}</p><h2 id="md-t" data-split>{{ __('La médina,') }} <em>{{ __('à pied.') }}</em></h2><p style="color:var(--mut);margin:20px 0 10px;max-width:46ch">{{ $s->string('medina_intro') }}</p>
  <ul class="places">
   @foreach($places as $p)
    <li data-k="{{ $p->key }}"><span class="pl-n">{{ $p->name }}</span><span class="pl-t"><b>{{ $p->travel_minutes }} min</b> {{ $p->travel_mode->label() }}</span></li>
   @endforeach
  </ul>
  <p style="margin-top:22px"><a class="btn btn--ghost" href="{{ lroute('explore') }}">{{ __('Explorer le quartier') }}</a></p>
 </div>
 <div class="pic"><x-lanternes.static-img name="derb" :alt="__('La porte cloutée du riad dans le derb')" sizes="(max-width:900px) 100vw, 45vw" w="1024" h="1280" data-speed=".15" /></div>
</div></section>

@if($reviews->isNotEmpty())
<section class="revs" aria-labelledby="av-t"><div class="wrap"><p class="kick">{{ __('Ils sont venus') }}</p><h2 id="av-t" data-split>{{ __('Ce qu\'on') }} <em>{{ __('nous écrit.') }}</em></h2>
 <div class="reviews">
  @foreach($reviews as $r)
   <figure><blockquote>« {{ $r->body }} »</blockquote><figcaption><b>{{ $r->author }}</b>@if($r->origin) · {{ $r->origin }}@endif</figcaption></figure>
  @endforeach
 </div></div></section>
@endif

<section class="book-s" id="reserver" aria-labelledby="bk-t"><x-lanternes.static-img name="terrasse" class="bg" alt="" w="1536" h="864" /><div class="wrap">
 <div><p class="kick">{{ __('Réserver en direct') }}</p><h2 id="bk-t" data-split>{{ __('Vos dates,') }} <em>{{ __('réponse en 2 h.') }}</em></h2>
  <ul class="direct">@foreach((array) $s->get('direct_perks') as $perk)<li><b>{{ $perk['title'] ?? '' }}</b><span>{{ $perk['text'] ?? '' }}</span></li>@endforeach</ul></div>
 <x-lanternes.quick-book :rooms="$rooms" />
</div></section>

@if($faqs->isNotEmpty())
<section class="faq-s" id="faq" aria-labelledby="fq-t"><div class="wrap"><div><p class="kick">{{ __('Infos pratiques') }}</p><h2 id="fq-t" data-split>{{ __('Avant de') }} <em>{{ __('venir.') }}</em></h2>
 <div class="map-facade" data-lat="{{ $s->string('map_lat') }}" data-lng="{{ $s->string('map_lng') }}" data-title="{{ __('Plan d\'accès au :riad', ['riad' => $riad]) }}"><button type="button">{{ __('Afficher le plan Google Maps') }}</button></div></div>
 <div class="faq">@foreach($faqs as $f)<details><summary>{{ $f->question }}</summary><p>{{ $f->answer }}</p></details>@endforeach</div></div></section>
@endif
</x-layouts.lanternes>
