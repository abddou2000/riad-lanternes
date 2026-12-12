@php /** @var \App\Models\ExperienceBooking $booking */ $s = app(\App\Support\Settings::class); @endphp
<x-layouts.lanternes :title="__('Réservation').' '.$booking->reference">
<x-slot:head><meta name="robots" content="noindex"></x-slot:head>
<x-lanternes.page-hero :kick="__('Réservation').' '.$booking->reference" image="hammam" :title="$booking->status === 'pending' ? __('Demande bien reçue.') : $booking->statusLabel().'.'" :plain="true" />
<section class="sec" style="padding-top:40px"><div class="wrap room-top" style="grid-template-columns:1.2fr 1fr">
  <div>
    @if(session('booking_created'))<div class="alert alert--ok" role="status">{{ __('Merci :name ! La réception vous confirme par e-mail ou WhatsApp en moins de 2 h (7 h – 23 h).', ['name' => $booking->guest->first_name]) }}</div>@endif
    <p><span class="status">{{ $booking->statusLabel() }}</span></p>
    <p style="margin-top:26px"><a class="btn btn--primary" href="https://wa.me/{{ $s->string('whatsapp') }}?text={{ rawurlencode(__('Bonjour, ma demande :ref', ['ref' => $booking->reference])) }}" target="_blank" rel="noopener">{{ __('Écrire à la réception sur WhatsApp') }}</a></p>
    <p class="muted" style="margin-top:16px;font-size:14px">{{ __('Gardez ce lien : il permet de suivre votre demande.') }}</p>
  </div>
  <aside class="panel">
    <h2>{{ __('Récapitulatif') }}</h2>
    <dl class="recap">
      <div><dt>{{ __('Expérience') }}</dt><dd>{{ $booking->experience->title }}</dd></div>
      <div><dt>{{ __('Date') }}</dt><dd>{{ $booking->date->translatedFormat('l j F Y') }}@if($booking->time_slot) · {{ __(['matin' => 'Matin', 'apres-midi' => 'Après-midi', 'soir' => 'Soir'][$booking->time_slot] ?? $booking->time_slot) }}@endif</dd></div>
      <div><dt>{{ __('Personnes') }}</dt><dd>{{ $booking->people }}</dd></div>
      <div><dt>{{ __('Au nom de') }}</dt><dd>{{ $booking->guest->full_name }}</dd></div>
      <div class="total"><dt>{{ __('Total') }}</dt><dd>{{ $booking->total()->format() }}</dd></div>
    </dl>
    <p class="muted" style="font-size:14px">{{ __('Paiement sur place.') }}</p>
  </aside>
</div></section>
</x-layouts.lanternes>
