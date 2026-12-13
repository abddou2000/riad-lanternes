@php
    // Page d'erreur hors route (adresse inconnue) : la langue se déduit de l'adresse.
    app()->setLocale(request()->is('en', 'en/*') ? 'en' : 'fr');
    $titles = [
        403 => __('Accès refusé'), 404 => __('Page introuvable'), 419 => __('Page expirée'),
        429 => __('Trop de demandes'),
    ];
    $texts = [
        403 => __('Vous n\'avez pas accès à cette page.'),
        404 => __('Cette page n\'existe pas ou a été déplacée.'),
        419 => __('La page est restée ouverte trop longtemps. Rechargez-la puis recommencez.'),
        429 => __('Merci de patienter une minute avant de réessayer.'),
    ];
@endphp
<x-layouts.lanternes :title="$titles[$code]">
<x-lanternes.page-hero :title="$titles[$code]" image="zellige" :plain="true" :crumbs="[$titles[$code] => null]" />
<section class="sec"><div class="wrap prose">
  <p>{{ $texts[$code] }}</p>
  <p><a class="btn btn--primary" href="{{ lroute('home') }}">{{ __('Retour à l\'accueil') }}</a> <a class="btn" href="{{ lroute('booking.search') }}">{{ __('Réserver') }}</a></p>
</div></section>
</x-layouts.lanternes>
