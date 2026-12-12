@php /** @var \App\Models\Booking $booking */ $s = app(\App\Support\Settings::class); @endphp
<x-print.layout :title="__('Confirmation').' '.$booking->reference">
<x-slot:actions><a href="{{ lroute('booking.show', ['reference' => $booking->reference, 't' => $booking->public_token]) }}">← {{ __('Retour') }}</a></x-slot:actions>
<header>
  <div><p class="brand">{{ $s->string('riad_name') }}</p><p class="mut">{{ $s->string('address') }}<br>{{ $s->string('phone') }} · {{ $s->string('email') }}</p></div>
  <div style="text-align:right"><h1>{{ $booking->status === \App\Enums\BookingStatus::Pending ? __('Demande de réservation') : __('Confirmation de séjour') }}</h1>
    <p><b>{{ $booking->reference }}</b><br><span class="mut">{{ $booking->status->label() }}</span></p></div>
</header>
<section class="grid">
  <div><h2>{{ __('Au nom de') }}</h2><p><b>{{ $booking->guest->full_name }}</b><br>{{ $booking->guest->email }}<br>{{ $booking->guest->phone }}</p></div>
  <div><h2>{{ __('Séjour') }}</h2><p>{{ __('Arrivée') }} : <b>{{ $booking->check_in->translatedFormat('l j F Y') }}</b> ({{ __('dès') }} {{ $s->string('check_in_from') }})<br>
    {{ __('Départ') }} : <b>{{ $booking->check_out->translatedFormat('l j F Y') }}</b> ({{ __('avant') }} {{ $s->string('check_out_until') }})<br>
    {{ trans_choice(':count adulte|:count adultes', $booking->adults) }}@if($booking->children), {{ trans_choice(':count enfant|:count enfants', $booking->children) }}@endif</p></div>
</section>
<table>
  <tbody>
    @foreach($booking->rooms as $line)<tr><td>{{ $line->room_name }} · {{ trans_choice(':count nuit|:count nuits', $line->nights) }}</td><td class="n">{{ \App\Domain\Pricing\Money::mad($line->subtotal_cents)->format() }}</td></tr>@endforeach
    @foreach($booking->extras as $x)<tr><td>{{ $x->label }} × {{ $x->quantity }}</td><td class="n">{{ \App\Domain\Pricing\Money::mad($x->total_cents)->format() }}</td></tr>@endforeach
  </tbody>
  <tfoot><tr class="total"><td>{{ __('Total') }}</td><td class="n">{{ $booking->total()->format() }}</td></tr></tfoot>
</table>
<p>{{ __('Paiement sur place.') }} {{ $s->string('cancellation_policy') }}</p>
<footer>{{ __('Adresse') }} : {{ $s->string('address') }}. {{ $s->string('medina_intro') }}</footer>
</x-print.layout>
