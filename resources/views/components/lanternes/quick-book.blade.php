@props(['rooms', 'selected' => null])
<form class="book" data-book method="get" action="{{ lroute('booking.search') }}">
  <div class="f-row">
    <label>{{ __('Arrivée') }}<input type="date" name="check_in" required min="{{ today()->toDateString() }}" value="{{ request('check_in') }}"></label>
    <label>{{ __('Nuits') }}<input type="number" name="nights" min="1" max="{{ \App\Domain\Availability\StayPeriod::MAX_NIGHTS }}" value="{{ request('nights', 3) }}" inputmode="numeric"></label>
    <label>{{ __('Personnes') }}<input type="number" name="adults" min="1" max="16" value="{{ request('adults', 2) }}" inputmode="numeric"></label>
  </div>
  <label>{{ __('Chambre') }}<select name="room">
    <option value="">{{ __('Peu importe, conseillez-moi') }}</option>
    @foreach($rooms as $r)
      <option value="{{ $r->slug }}" @selected($selected === $r->slug)>{{ $r->name }} · {{ $r->type }} · {{ __('dès') }} {{ $r->basePrice()->format() }}</option>
    @endforeach
  </select></label>
  <button class="btn btn--primary" type="submit">{{ __('Vérifier mes dates') }}</button>
  <p class="f-note">{{ __('Disponibilités en temps réel. Réponse de la réception en moins de 2 h, de 7 h à 23 h.') }}</p>
</form>
