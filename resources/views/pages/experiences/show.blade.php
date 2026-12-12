@php /** @var \App\Models\Experience $experience */ @endphp
<x-layouts.lanternes :title="$experience->title" :description="$experience->summary">
<x-lanternes.page-hero :kick="__('Expérience')" :media="$experience->getFirstMedia('photo')" :title="$experience->title" :crumbs="[__('Expériences') => lroute('experiences.index'), $experience->title => null]">
  <x-slot:lead>{{ $experience->durationText() }} · {{ $experience->price()->format() }} {{ $experience->price_unit->label() }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap room-top">
  <div class="prose" style="font-size:1.1rem">
    @foreach(preg_split('/\n{2,}/', (string) ($experience->description ?? $experience->summary)) as $para)<p>{{ $para }}</p>@endforeach
  </div>
  <div class="room-side panel">
    <h2>{{ __('Réserver') }}</h2>
    @if($experience->is_bookable_alone)
      @if($errors->any())<div class="alert alert--err" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
      <form class="fields" method="post" action="{{ lroute('experiences.book', $experience) }}" data-once novalidate>
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
        <div class="hp" aria-hidden="true"><label>Site web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <p class="muted">{{ __('Sans séjour au riad : choisissez votre date, la réception confirme en moins de 2 h.') }}</p>
        <div class="f-2">
          <label>{{ __('Date') }}<input type="date" name="date" required min="{{ today()->addDay()->toDateString() }}" max="{{ today()->addDays(\App\Actions\Experiences\BookExperience::MAX_DAYS_AHEAD)->toDateString() }}" value="{{ old('date') }}"></label>
          <label>{{ __('Personnes') }}<input type="number" name="people" min="1" max="{{ $experience->max_people ?? 30 }}" value="{{ old('people', 2) }}" required inputmode="numeric"></label>
        </div>
        <label>{{ __('Moment') }}<select name="time_slot"><option value="">{{ __('Peu importe') }}</option>@foreach(['matin' => 'Matin', 'apres-midi' => 'Après-midi', 'soir' => 'Soir'] as $v => $l)<option value="{{ $v }}" @selected(old('time_slot') === $v)>{{ __($l) }}</option>@endforeach</select></label>
        <div class="f-2">
          <label>{{ __('Prénom') }}<input name="first_name" required autocomplete="given-name" value="{{ old('first_name') }}"></label>
          <label>{{ __('Nom') }}<input name="last_name" required autocomplete="family-name" value="{{ old('last_name') }}"></label>
        </div>
        <div class="f-2">
          <label>{{ __('E-mail') }}<input type="email" name="email" required autocomplete="email" value="{{ old('email') }}"></label>
          <label>{{ __('Téléphone / WhatsApp') }}<input type="tel" name="phone" required autocomplete="tel" value="{{ old('phone') }}"></label>
        </div>
        <label>{{ __('Demandes particulières') }}<textarea name="notes" maxlength="1000">{{ old('notes') }}</textarea></label>
        <label class="check"><input type="checkbox" name="accept" value="1" required @checked(old('accept'))><span><b>{{ __('J\'accepte les conditions') }}</b><small>{{ __('Paiement sur place.') }} <a href="{{ lroute('privacy') }}">{{ __('Données personnelles') }}</a>.</small></span></label>
        <button class="btn btn--primary" type="submit">{{ __('Envoyer ma demande') }}</button>
      </form>
      <p class="muted" style="margin-top:18px">{{ __('Vous séjournez au riad ? Ajoutez-la plutôt en réservant votre chambre.') }}</p>
    @else
    <p class="muted">{{ __('Ajoutez cette expérience au moment de réserver votre chambre, ou demandez-la à la réception pendant le séjour.') }}</p>
    @if($experience->max_people)<p class="muted">{{ __('Jusqu\'à :n personnes.', ['n' => $experience->max_people]) }}</p>@endif
    <a class="btn btn--primary" href="{{ lroute('booking.search') }}">{{ __('Vérifier mes dates') }}</a>
    @endif
  </div>
</div></section>
</x-layouts.lanternes>
