@php
    /** @var \App\Models\Booking $booking */
    $s = app(\App\Support\Settings::class);
    $msg = "Bonjour {$s->string('riad_name')}, je viens d'envoyer la demande {$booking->reference} : arrivée le {$booking->check_in->format('d/m/Y')}, {$booking->period()->nightsCount()} nuit(s). Merci !";
@endphp
<x-layouts.lanternes :title="'Réservation '.$booking->reference">
<x-slot:head><meta name="robots" content="noindex"></x-slot:head>
<x-lanternes.page-hero kick="Réservation {{ $booking->reference }}" image="nuit" :title="$booking->status === \App\Enums\BookingStatus::Pending ? 'Demande bien reçue.' : $booking->status->label().'.'" :plain="true" />
<section class="sec" style="padding-top:40px"><div class="wrap room-top" style="grid-template-columns:1.2fr 1fr">
  <div>
    <x-lanternes.steps :current="4" />
    @if(session('booking_created'))<div class="alert alert--ok" role="status">Merci {{ $booking->guest->first_name }} ! Votre chambre est bloquée. La réception vous confirme par e-mail ou WhatsApp en moins de 2 h (7 h – 23 h).</div>@endif
    <p><span class="status">{{ $booking->status->label() }}</span></p>
    @if($booking->status === \App\Enums\BookingStatus::Pending && $booking->expires_at)
      <p class="muted" style="margin-top:14px">Sans confirmation de la réception avant le {{ $booking->expires_at->translatedFormat('j F à H\hi') }}, la demande sera libérée.</p>
    @endif
    <p style="margin-top:26px"><a class="btn btn--primary" href="https://wa.me/{{ $s->string('whatsapp') }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener">Écrire à la réception sur WhatsApp</a></p>
    <p class="muted" style="margin-top:16px;font-size:14px">Gardez ce lien : il permet de suivre votre demande.</p>
  </div>
  <aside class="panel">
    <h2>Récapitulatif</h2>
    <dl class="recap">
      <div><dt>Référence</dt><dd>{{ $booking->reference }}</dd></div>
      <div><dt>Au nom de</dt><dd>{{ $booking->guest->full_name }}</dd></div>
      <div><dt>Arrivée</dt><dd>{{ $booking->check_in->translatedFormat('l j F Y') }}</dd></div>
      <div><dt>Départ</dt><dd>{{ $booking->check_out->translatedFormat('l j F Y') }}</dd></div>
      @foreach($booking->rooms as $line)<div><dt>{{ $line->room_name }} · {{ $line->nights }} nuit{{ $line->nights > 1 ? 's' : '' }}</dt><dd>{{ \App\Domain\Pricing\Money::mad($line->subtotal_cents)->format() }}</dd></div>@endforeach
      @foreach($booking->extras as $x)<div><dt>{{ $x->label }} × {{ $x->quantity }}</dt><dd>{{ \App\Domain\Pricing\Money::mad($x->total_cents)->format() }}</dd></div>@endforeach
      <div class="total"><dt>Total</dt><dd>{{ $booking->total()->format() }}</dd></div>
    </dl>
  </aside>
</div></section>
</x-layouts.lanternes>
