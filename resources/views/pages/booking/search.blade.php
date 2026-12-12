@php /** @var \App\Domain\Availability\StayPeriod|null $period */ @endphp
<x-layouts.lanternes :title="__('Vérifier mes dates')" :description="__('Disponibilités en temps réel et réservation en direct.')">
<x-lanternes.page-hero :kick="__('Réserver en direct')" image="terrasse" :title="__('Vos dates.')" :plain="true" :crumbs="[__('Réserver') => null]" />
<section class="sec" style="padding-top:40px"><div class="wrap">
  <x-lanternes.steps :current="$period ? 2 : 1" />
  @if($errors->any())<div class="alert alert--err" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
  @if(session('booking_error'))<div class="alert alert--err" role="alert">{{ session('booking_error') }}</div>@endif

  <div class="room-top" style="grid-template-columns:1fr 1.6fr">
    <div class="panel">
      <h2>{{ __('Séjour') }}</h2>
      <form class="fields" method="get" action="{{ lroute('booking.search') }}">
        <label>{{ __('Arrivée') }}<input type="date" name="check_in" required min="{{ today()->toDateString() }}" value="{{ old('check_in', $input['check_in'] ?? '') }}"></label>
        <div class="f-2">
          <label>{{ __('Nuits') }}<input type="number" name="nights" min="1" max="{{ \App\Domain\Availability\StayPeriod::MAX_NIGHTS }}" value="{{ $input['nights'] ?? 3 }}" required></label>
          <label>{{ __('Adultes') }}<input type="number" name="adults" min="1" max="16" value="{{ $input['adults'] ?? 2 }}" required></label>
        </div>
        <label>{{ __('Enfants') }}<input type="number" name="children" min="0" max="10" value="{{ $input['children'] ?? 0 }}"></label>
        @if(!empty($input['room']))<input type="hidden" name="room" value="{{ $input['room'] }}">@endif
        <button class="btn btn--primary" type="submit">{{ __('Voir les disponibilités') }}</button>
      </form>
    </div>

    <div>
      @if($period)
        <p class="kick">{{ __('Du :from au :to', ['from' => $period->checkIn->translatedFormat('j F Y'), 'to' => $period->checkOut->translatedFormat('j F Y')]) }} · {{ trans_choice(':count nuit|:count nuits', $period->nightsCount()) }}</p>
        @if($results->isEmpty())
          <div class="empty">
            <p style="font:400 1.6rem var(--fd);color:var(--fg)">{{ __('Le riad est complet à ces dates.') }}</p>
            <p>{{ __('Essayez d\'autres dates, ou écrivez-nous : nous vous proposerons une solution.') }}</p>
            <p style="margin-top:16px"><a class="btn btn--ghost" href="https://wa.me/{{ app(\App\Support\Settings::class)->string('whatsapp') }}">{{ __('Écrire sur WhatsApp') }}</a></p>
          </div>
        @else
          <div class="avail">
            @foreach($results as $r)
              @php /** @var \App\Models\Room $room */ $room = $r['room']; $quote = $r['quote']; @endphp
              <article @if(($input['room'] ?? null) === $room->slug) style="border-color:var(--acc)" @endif>
                <div class="a-im"><x-lanternes.media-img :media="$room->getFirstMedia('photos')" :alt="$room->name" sizes="180px" /></div>
                <div>
                  <h3>{{ $room->name }}</h3>
                  <p class="muted">{{ $room->type }} · {{ $room->max_guests }} {{ __('pers. max') }} @if($room->surface_m2)· {{ $room->surface_m2 }} m²@endif</p>
                  <p class="muted" style="font-size:.92rem">{{ $room->short_description }}</p>
                  @if($r['left'] === 1 && $room->activeUnits->count() > 1)<p class="acc" style="font-size:.92rem">{{ __('Plus qu\'une chambre de ce type à ces dates.') }}</p>@endif
                </div>
                <div class="a-price">
                  <span><b>{{ $quote->total()->format() }}</b><br><small>{{ trans_choice(':count nuit|:count nuits', $quote->nights()) }}, {{ __('petit-déjeuner inclus') }}</small></span>
                  @if($quote->minNights > $period->nightsCount())
                    <small>{{ __('Minimum :n nuits à ces dates', ['n' => $quote->minNights]) }}</small>
                  @else
                    <a class="btn btn--primary" href="{{ lroute('booking.details', array_merge($query, ['room' => $room->slug])) }}">{{ __('Choisir') }}</a>
                  @endif
                </div>
              </article>
            @endforeach
          </div>
        @endif
      @else
        <div class="empty"><p style="font:400 1.6rem var(--fd);color:var(--fg)">{{ __('Choisissez vos dates.') }}</p><p>{{ __('Les disponibilités s\'affichent en temps réel.') }}</p></div>
      @endif
    </div>
  </div>
</div></section>
</x-layouts.lanternes>
