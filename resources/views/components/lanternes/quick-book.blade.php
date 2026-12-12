@props(['rooms', 'selected' => null])
<form class="book" data-book method="get" action="{{ route('booking.search') }}">
  <div class="f-row">
    <label>Arrivée<input type="date" name="check_in" required min="{{ today()->toDateString() }}" value="{{ request('check_in') }}"></label>
    <label>Nuits<input type="number" name="nights" min="1" max="{{ \App\Domain\Availability\StayPeriod::MAX_NIGHTS }}" value="{{ request('nights', 3) }}" inputmode="numeric"></label>
    <label>Personnes<input type="number" name="adults" min="1" max="16" value="{{ request('adults', 2) }}" inputmode="numeric"></label>
  </div>
  <label>Chambre<select name="room">
    <option value="">Peu importe, conseillez-moi</option>
    @foreach($rooms as $r)
      <option value="{{ $r->slug }}" @selected($selected === $r->slug)>{{ $r->name }} · {{ $r->type }} · dès {{ $r->basePrice()->format() }}</option>
    @endforeach
  </select></label>
  <button class="btn btn--primary" type="submit">Vérifier mes dates</button>
  <p class="f-note">Disponibilités en temps réel. Réponse de la réception en moins de 2 h, de 7 h à 23 h.</p>
</form>
