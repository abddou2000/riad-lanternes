@php
    /** @var \App\Models\Booking $booking */
    $s = app(\App\Support\Settings::class);
    $msg = __('Bonjour :riad, je viens d\'envoyer la demande :ref : arrivée le :date, :n nuit(s). Merci !', ['riad' => $s->string('riad_name'), 'ref' => $booking->reference, 'date' => $booking->check_in->format('d/m/Y'), 'n' => $booking->period()->nightsCount()]);
@endphp
<x-layouts.lanternes :title="__('Réservation').' '.$booking->reference">
<x-slot:head><meta name="robots" content="noindex"></x-slot:head>
<x-lanternes.page-hero :kick="__('Réservation').' '.$booking->reference" image="nuit" :title="$booking->status === \App\Enums\BookingStatus::Pending ? __('Demande bien reçue.') : $booking->status->label().'.'" :plain="true" />
<section class="sec" style="padding-top:40px"><div class="wrap room-top" style="grid-template-columns:1.2fr 1fr">
  <div>
    <x-lanternes.steps :current="4" />
    @if(session('booking_created'))<div class="alert alert--ok" role="status">{{ __('Merci :name ! Votre chambre est bloquée. La réception vous confirme par e-mail ou WhatsApp en moins de 2 h (7 h – 23 h).', ['name' => $booking->guest->first_name]) }}</div>@endif
    <p><span class="status">{{ $booking->status->label() }}</span></p>
    @if($booking->status === \App\Enums\BookingStatus::Pending && $booking->expires_at)
      <p class="muted" style="margin-top:14px">{{ __('Sans confirmation de la réception avant le :date, la demande sera libérée.', ['date' => $booking->expires_at->translatedFormat(app()->getLocale() === 'en' ? 'j F, H:i' : 'j F à H\hi')]) }}</p>
    @endif
    @if(request('paiement') === 'ok')<div class="alert alert--ok" role="status" style="margin-top:14px">{{ __('Merci ! Le paiement est en cours de validation par la banque. Cette page se met à jour dès sa confirmation.') }}</div>@endif
    @if(session('payment_error') || in_array(request('paiement'), ['echec', 'annule'], true))<div class="alert alert--err" role="alert" style="margin-top:14px">{{ session('payment_error') ?? __('Le paiement n\'a pas abouti. Vous pouvez réessayer ou payer sur place.') }}</div>@endif
    @php $pay = app(\App\Domain\Payments\PaymentService::class); $paid = $booking->paidCents(); @endphp
    @if($paid > 0)
      <p class="acc" style="margin-top:14px">{{ __('Acompte payé : :amount.', ['amount' => \App\Domain\Pricing\Money::mad($paid)->format()]) }}</p>
    @elseif($pay->canPay($booking))
      <p style="margin-top:22px"><a class="btn btn--primary" href="{{ lroute('booking.pay', ['reference' => $booking->reference, 't' => $booking->public_token]) }}">{{ __('Payer l\'acompte (:amount) et confirmer tout de suite', ['amount' => \App\Domain\Pricing\Money::mad($pay->depositCents($booking))->format()]) }}</a></p>
    @endif
    <p style="margin-top:26px"><a class="btn btn--primary" href="https://wa.me/{{ $s->string('whatsapp') }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener">{{ __('Écrire à la réception sur WhatsApp') }}</a></p>
    <p class="muted" style="margin-top:16px;font-size:14px">{{ __('Gardez ce lien : il permet de suivre votre demande.') }} <a href="{{ lroute('booking.print', ['reference' => $booking->reference, 't' => $booking->public_token]) }}">{{ __('Version imprimable / PDF') }}</a></p>
  </div>
  <aside class="panel">
    <h2>{{ __('Récapitulatif') }}</h2>
    <dl class="recap">
      <div><dt>{{ __('Référence') }}</dt><dd>{{ $booking->reference }}</dd></div>
      <div><dt>{{ __('Au nom de') }}</dt><dd>{{ $booking->guest->full_name }}</dd></div>
      <div><dt>{{ __('Arrivée') }}</dt><dd>{{ $booking->check_in->translatedFormat('l j F Y') }}</dd></div>
      <div><dt>{{ __('Départ') }}</dt><dd>{{ $booking->check_out->translatedFormat('l j F Y') }}</dd></div>
      @foreach($booking->rooms as $line)<div><dt>{{ $line->room_name }} · {{ trans_choice(':count nuit|:count nuits', $line->nights) }}</dt><dd>{{ \App\Domain\Pricing\Money::mad($line->subtotal_cents)->format() }}</dd></div>@endforeach
      @foreach($booking->extras as $x)<div><dt>{{ $x->label }} × {{ $x->quantity }}</dt><dd>{{ \App\Domain\Pricing\Money::mad($x->total_cents)->format() }}</dd></div>@endforeach
      <div class="total"><dt>{{ __('Total') }}</dt><dd>{{ $booking->total()->format() }}</dd></div>
    </dl>
  </aside>
</div></section>
</x-layouts.lanternes>
