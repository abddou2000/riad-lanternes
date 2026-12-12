@php /** @var \App\Domain\Availability\StayPeriod|null $period */ @endphp
<x-layouts.lanternes title="Vérifier mes dates" description="Disponibilités en temps réel et réservation en direct.">
<x-lanternes.page-hero kick="Réserver en direct" image="terrasse" :title="'Vos dates.'" :plain="true" :crumbs="['Réserver' => null]" />
<section class="sec" style="padding-top:40px"><div class="wrap">
  <x-lanternes.steps :current="$period ? 2 : 1" />
  @if($errors->any())<div class="alert alert--err" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
  @if(session('booking_error'))<div class="alert alert--err" role="alert">{{ session('booking_error') }}</div>@endif

  <div class="room-top" style="grid-template-columns:1fr 1.6fr">
    <div class="panel">
      <h2>Séjour</h2>
      <form class="fields" method="get" action="{{ route('booking.search') }}">
        <label>Arrivée<input type="date" name="check_in" required min="{{ today()->toDateString() }}" value="{{ old('check_in', $input['check_in'] ?? '') }}"></label>
        <div class="f-2">
          <label>Nuits<input type="number" name="nights" min="1" max="{{ \App\Domain\Availability\StayPeriod::MAX_NIGHTS }}" value="{{ $input['nights'] ?? 3 }}" required></label>
          <label>Adultes<input type="number" name="adults" min="1" max="16" value="{{ $input['adults'] ?? 2 }}" required></label>
        </div>
        <label>Enfants<input type="number" name="children" min="0" max="10" value="{{ $input['children'] ?? 0 }}"></label>
        @if(!empty($input['room']))<input type="hidden" name="room" value="{{ $input['room'] }}">@endif
        <button class="btn btn--primary" type="submit">Voir les disponibilités</button>
      </form>
    </div>

    <div>
      @if($period)
        <p class="kick">Du {{ $period->checkIn->translatedFormat('j F Y') }} au {{ $period->checkOut->translatedFormat('j F Y') }} · {{ $period->nightsCount() }} nuit{{ $period->nightsCount() > 1 ? 's' : '' }}</p>
        @if($results->isEmpty())
          <div class="empty">
            <p style="font:400 1.6rem var(--fd);color:var(--fg)">Le riad est complet à ces dates.</p>
            <p>Essayez d'autres dates, ou écrivez-nous : nous vous proposerons une solution.</p>
            <p style="margin-top:16px"><a class="btn btn--ghost" href="https://wa.me/{{ app(\App\Support\Settings::class)->string('whatsapp') }}">Écrire sur WhatsApp</a></p>
          </div>
        @else
          <div class="avail">
            @foreach($results as $r)
              @php /** @var \App\Models\Room $room */ $room = $r['room']; $quote = $r['quote']; @endphp
              <article @if(($input['room'] ?? null) === $room->slug) style="border-color:var(--acc)" @endif>
                <div class="a-im"><x-lanternes.media-img :media="$room->getFirstMedia('photos')" :alt="$room->name" sizes="180px" /></div>
                <div>
                  <h3>{{ $room->name }}</h3>
                  <p class="muted">{{ $room->type }} · {{ $room->max_guests }} pers. max @if($room->surface_m2)· {{ $room->surface_m2 }} m²@endif</p>
                  <p class="muted" style="font-size:.92rem">{{ $room->short_description }}</p>
                  @if($r['left'] === 1 && $room->activeUnits->count() > 1)<p class="acc" style="font-size:.92rem">Plus qu'une chambre de ce type à ces dates.</p>@endif
                </div>
                <div class="a-price">
                  <span><b>{{ $quote->total()->format() }}</b><br><small>{{ $quote->nights() }} nuit{{ $quote->nights() > 1 ? 's' : '' }}, petit-déjeuner inclus</small></span>
                  @if($quote->minNights > $period->nightsCount())
                    <small>Minimum {{ $quote->minNights }} nuits à ces dates</small>
                  @else
                    <a class="btn btn--primary" href="{{ route('booking.details', array_merge($query, ['room' => $room->slug])) }}">Choisir</a>
                  @endif
                </div>
              </article>
            @endforeach
          </div>
        @endif
      @else
        <div class="empty"><p style="font:400 1.6rem var(--fd);color:var(--fg)">Choisissez vos dates.</p><p>Les disponibilités s'affichent en temps réel.</p></div>
      @endif
    </div>
  </div>
</div></section>
</x-layouts.lanternes>
