@props(['media' => null, 'alt' => '', 'sizes' => '100vw', 'class' => '', 'lazy' => true, 'fallback' => 'patio', 'priority' => false])
@php
    /** @var \Spatie\MediaLibrary\MediaCollections\Models\Media|null $media */
    if ($media) {
        $l = $media->hasGeneratedConversion('l') ? $media->getUrl('l') : $media->getUrl();
        $sm = $media->hasGeneratedConversion('s') ? $media->getUrl('s') : $l;
    } else {
        $l = asset('images/lanternes/'.$fallback.'.webp');
        $sm = asset('images/lanternes/'.$fallback.'-s.webp');
    }
@endphp
<img class="{{ $class }}" src="{{ $l }}" srcset="{{ $sm }} 800w, {{ $l }} 1600w" sizes="{{ $sizes }}" alt="{{ $alt }}" @if($priority) fetchpriority="high" @elseif($lazy) loading="lazy" @endif decoding="async" {{ $attributes }}>
