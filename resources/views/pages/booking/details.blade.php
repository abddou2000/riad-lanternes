@php /** @var \App\Models\Room $room */ /** @var \App\Domain\Pricing\Quote $quote */ @endphp
<x-layouts.lanternes :title="__('Vos coordonnées')" :description="__('Finaliser la demande de réservation.')">
<x-lanternes.page-hero :kick="__('Réserver en direct')" :media="$room->getFirstMedia('photos')" :title="$room->name" :plain="true" :crumbs="[__('Réserver') => lroute('booking.search', $query), __('Coordonnées') => null]" />
<section class="sec" style="padding-top:40px"><div class="wrap">
  <x-lanternes.steps :current="3" />
  @if($errors->any())<div class="alert alert--err" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

  <form method="post" action="{{ lroute('booking.store') }}" data-once class="room-top" style="grid-template-columns:1.4fr 1fr" novalidate>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
    <input type="hidden" name="room" value="{{ $room->slug }}">
    <input type="hidden" name="check_in" value="{{ $period->checkIn->toDateString() }}">
    <input type="hidden" name="nights" value="{{ $period->nightsCount() }}">
    <input type="hidden" name="adults" value="{{ $adults }}">
    <input type="hidden" name="children" value="{{ $children }}">
    <div class="hp" aria-hidden="true"><label>Site web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <div class="panel fields">
      <h2>{{ __('Vos coordonnées') }}</h2>
      <div class="f-2">
        <label>{{ __('Prénom') }}<input name="first_name" required autocomplete="given-name" value="{{ old('first_name') }}" @error('first_name') aria-invalid="true" @enderror>@error('first_name')<span class="err">{{ $message }}</span>@enderror</label>
        <label>{{ __('Nom') }}<input name="last_name" required autocomplete="family-name" value="{{ old('last_name') }}" @error('last_name') aria-invalid="true" @enderror>@error('last_name')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <div class="f-2">
        <label>{{ __('E-mail') }}<input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>@error('email')<span class="err">{{ $message }}</span>@enderror</label>
        <label>{{ __('Téléphone / WhatsApp') }}<input type="tel" name="phone" required autocomplete="tel" value="{{ old('phone') }}" @error('phone') aria-invalid="true" @enderror>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
      </div>
      <div class="f-2">
        <label>{{ __('Pays') }}<select name="country">@foreach(['FR' => 'France', 'MA' => 'Maroc', 'BE' => 'Belgique', 'CH' => 'Suisse', 'ES' => 'Espagne', 'IT' => 'Italie', 'GB' => 'Royaume-Uni', 'DE' => 'Allemagne', 'NL' => 'Pays-Bas', 'US' => 'États-Unis', 'CA' => 'Canada'] as $code => $name)<option value="{{ $code }}" @selected(old('country', app()->getLocale() === 'en' ? 'GB' : 'FR') === $code)>{{ __($name) }}</option>@endforeach<option value="" @selected(old('country') === '')>{{ __('Autre') }}</option></select></label>
        <label>{{ __('Heure d\'arrivée prévue') }}<select name="arrival_time">@foreach(['' => 'Je ne sais pas encore', '14-17' => '14 h – 17 h', '17-20' => '17 h – 20 h', '20-23' => '20 h – 23 h', '23+' => 'Après 23 h'] as $v => $l)<option value="{{ $v }}" @selected(old('arrival_time') === $v)>{{ __($l) }}</option>@endforeach</select></label>
      </div>
      <label>{{ __('Demandes particulières') }}<textarea name="notes" maxlength="1000" placeholder="{{ __('Lit bébé, anniversaire, régime alimentaire…') }}">{{ old('notes') }}</textarea></label>

      @if($extras->isNotEmpty())
        <h3 style="margin-top:12px">{{ __('Ajouter au séjour') }}</h3>
        @foreach($extras as $x)
          <label class="check">
            <input type="checkbox" name="extras[{{ $x->id }}][on]" value="1" @checked(old("extras.{$x->id}.on"))>
            <span style="flex:1"><b>{{ $x->title }}</b><small>{{ $x->durationText() }} · {{ $x->price()->format() }} {{ $x->price_unit->label() }}</small></span>
            @if($x->price_unit === \App\Enums\PriceUnit::PerPerson)
              <input class="qty" type="number" name="extras[{{ $x->id }}][qty]" min="1" max="16" value="{{ old("extras.{$x->id}.qty", $adults) }}" aria-label="{{ __('Nombre de personnes') }}">
            @endif
          </label>
        @endforeach
      @endif

      <label class="check"><input type="checkbox" name="accept" value="1" required @checked(old('accept'))><span><b>{{ __('J\'accepte les conditions') }}</b><small>{{ app(\App\Support\Settings::class)->string('cancellation_policy') }} {{ __('Paiement sur place.') }} <a href="{{ lroute('privacy') }}">{{ __('Données personnelles') }}</a>.</small></span></label>
      @error('accept')<span class="err">{{ $message }}</span>@enderror
      <button class="btn btn--primary" type="submit" style="justify-self:start">{{ __('Envoyer ma demande') }}</button>
      <p class="muted" style="font-size:14px">{{ __('Aucun paiement maintenant. La chambre est bloquée pour vous pendant que la réception confirme.') }}</p>
    </div>

    <aside class="panel room-side">
      <h2>{{ __('Récapitulatif') }}</h2>
      <dl class="recap">
        <div><dt>{{ __('Chambre') }}</dt><dd>{{ $room->name }}<br><small class="muted">{{ $room->type }}</small></dd></div>
        <div><dt>{{ __('Arrivée') }}</dt><dd>{{ $period->checkIn->translatedFormat('l j F Y') }}</dd></div>
        <div><dt>{{ __('Départ') }}</dt><dd>{{ $period->checkOut->translatedFormat('l j F Y') }}</dd></div>
        <div><dt>{{ __('Personnes') }}</dt><dd>{{ trans_choice(':count adulte|:count adultes', $adults) }}@if($children), {{ trans_choice(':count enfant|:count enfants', $children) }}@endif</dd></div>
        @foreach($quote->nightlyPrices as $d => $c)
          <div><dt>{{ __('Nuit du :d', ['d' => \Carbon\CarbonImmutable::parse($d)->format('d/m')]) }}</dt><dd>{{ \App\Domain\Pricing\Money::mad($c)->format() }}</dd></div>
        @endforeach
        <div class="total"><dt>{{ __('Chambre') }}</dt><dd>{{ $quote->total()->format() }}</dd></div>
      </dl>
      <p class="muted" style="font-size:14px">{{ __('Les options cochées s\'ajoutent au total, calculé par le riad.') }}</p>
    </aside>
  </form>
</div></section>
</x-layouts.lanternes>
