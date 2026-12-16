@props(['title' => null, 'description' => null, 'ogImage' => null, 'home' => false])
@php
    /** @var \App\Support\Settings $s */
    $s = app(\App\Support\Settings::class);
    $riad = $s->string('riad_name');
    $fullTitle = $title ? $title.' | '.$riad : __('Riad à :city médina, :district', ['city' => $s->string('city'), 'district' => $s->string('district')]).' | '.$riad;
    $desc = $description ?? $s->string('hero_lead');
    $anchor = fn (string $id) => $home ? '#'.$id : lroute('home').'#'.$id;
    $locale = app()->getLocale();
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($desc), 160) }}">
<link rel="canonical" href="{{ url()->current() }}">
@if(request()->route()?->getName() && ! str_contains((string) request()->route()?->getName(), 'booking.'))
<link rel="alternate" hreflang="fr" href="{{ switch_locale_url('fr') }}"><link rel="alternate" hreflang="en" href="{{ switch_locale_url('en') }}"><link rel="alternate" hreflang="x-default" href="{{ switch_locale_url('fr') }}">
@endif
<meta property="og:locale" content="{{ $locale === 'en' ? 'en_GB' : 'fr_FR' }}">
<meta property="og:type" content="website"><meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($desc), 200) }}">
<meta property="og:image" content="{{ $ogImage ?? asset('images/lanternes/og.jpg') }}">
<meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="#0c1220">
<script>try{if(localStorage.getItem('site-theme')==='light'){document.documentElement.dataset.theme='light';document.querySelector('meta[name=theme-color]').content='#ffffff'}}catch(e){}</script>
<link rel="icon" href="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20rx%3D%2214%22%20fill%3D%22%23b5562e%22/%3E%3Cpath%20d%3D%22M54.0%2C32.0%20L43.8%2C36.9%20L47.6%2C47.6%20L36.9%2C43.8%20L32.0%2C54.0%20L27.1%2C43.8%20L16.4%2C47.6%20L20.2%2C36.9%20L10.0%2C32.0%20L20.2%2C27.1%20L16.4%2C16.4%20L27.1%2C20.2%20L32.0%2C10.0%20L36.9%2C20.2%20L47.6%2C16.4%20L43.8%2C27.1%20Z%22%20fill%3D%22%23f4eee2%22/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Raleway:wght@400;500;600&family=Aref+Ruqaa:wght@700&display=swap" rel="stylesheet">
@vite(['resources/css/lanternes.css', 'resources/js/app.js'])
{{ $head ?? '' }}
</head>
<body id="top">
<a class="skip" href="#main">{{ __('Aller au contenu') }}</a>
<header class="site-header">
  <a class="brand" href="{{ lroute('home') }}">{{ $riad }}</a>
  <button class="nav-toggle" aria-expanded="false" aria-controls="nav" data-nav-toggle><span class="sr">Menu</span><span aria-hidden="true">Menu</span></button>
  <nav id="nav" class="nav">
    <a href="{{ lroute('rooms.index') }}">{{ __('Chambres') }}</a>
    <a href="{{ lroute('table') }}">{{ __('La table') }}</a>
    <a href="{{ lroute('experiences.index') }}">{{ __('Expériences') }}</a>
    <a href="{{ lroute('gallery') }}">{{ __('Galerie') }}</a>
    <a href="{{ lroute('explore') }}">{{ __('Explorer') }}</a>
    <a href="{{ lroute('infos') }}">{{ __('Infos') }}</a>
    <a class="btn btn--primary" data-magnetic href="{{ lroute('booking.search') }}">{{ __('Vérifier mes dates') }}</a>
    <a class="lang" href="{{ switch_locale_url($locale === 'en' ? 'fr' : 'en') }}" hreflang="{{ $locale === 'en' ? 'fr' : 'en' }}" lang="{{ $locale === 'en' ? 'fr' : 'en' }}">{{ $locale === 'en' ? 'FR' : 'EN' }}<span class="sr"> – {{ $locale === 'en' ? 'Version française' : 'English version' }}</span></a>
  </nav>
  <button class="theme-tg" type="button" data-theme-toggle aria-pressed="false" data-l-dark="{{ __('Passer en mode sombre') }}" data-l-light="{{ __('Passer en mode clair') }}" aria-label="{{ __('Passer en mode clair') }}" title="{{ __('Passer en mode clair') }}"><svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg><svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
</header>
<main id="main">
{{ $slot }}
</main>
<footer class="site-footer">
  <div class="ft-grid">
    <div><p class="ft-brand">{{ $riad }}</p><p>{{ $s->string('tagline') }}</p></div>
    <address>{{ $s->string('address') }}<br><a href="tel:{{ preg_replace('/[^+\d]/', '', $s->string('phone')) }}">{{ $s->string('phone') }}</a><br><a href="mailto:{{ $s->string('email') }}">{{ $s->string('email') }}</a></address>
    <div>
      <p>{{ $s->string('reception_hours') }}</p>
      <p>{{ __('Arrivée dès :in · départ :out', ['in' => str_replace(':00', ' h', $s->string('check_in_from')), 'out' => str_replace(':00', ' h', $s->string('check_out_until'))]) }}</p>
      <p><a href="https://wa.me/{{ $s->string('whatsapp') }}?text={{ rawurlencode(__('Bonjour :riad, je prépare un séjour à Marrakech et j\'ai une question : ', ['riad' => $riad])) }}">{{ __('Écrire sur WhatsApp') }}</a></p>
    </div>
  </div>
  <p class="ft-small">© <span data-year>{{ date('Y') }}</span> {{ $riad }} · <a href="{{ lroute('legal') }}">{{ __('Mentions légales') }}</a> · <a href="{{ lroute('privacy') }}">{{ __('Confidentialité') }}</a></p>
</footer>
@unless(request()->routeIs('booking.*', 'en.booking.*'))
{{-- bouton fixe « Vérifier mes dates » : masqué là où l'on réserve déjà (il cachait le formulaire sur mobile) --}}
@unless(request()->routeIs('booking.*', 'en.booking.*', 'experiences.show', 'en.experiences.show', 'experience-booking.*', 'en.experience-booking.*'))
<a class="sticky-cta btn btn--primary" href="{{ lroute('booking.search') }}">{{ __('Vérifier mes dates') }} · {{ __('dès') }} {{ \App\Domain\Pricing\Money::mad((int) (\App\Models\Room::query()->published()->min('base_price_cents') ?? 0))->format() }}</a>
@endunless
@endunless
</body>
</html>
