<x-layouts.lanternes :title="__('La table du riad')" :description="__('Petit-déjeuner, déjeuner et dîner au riad : menus, horaires et prix.')">
<x-lanternes.page-hero :kick="__('La table du riad')" image="petitdej" :title="__('Du msemen du matin au dîner à la bougie.')" :crumbs="[__('La table') => null]">
  <x-slot:lead>{{ __('Tout est préparé ici, le jour même, avec ce que Fatima rapporte du marché.') }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap meals">
  @forelse($menus as $menu)
    <article class="meal" id="{{ $menu->meal_type->value }}">
      <div class="m-head">
        <p class="m-ar" lang="ar" aria-hidden="true">{{ $menu->meal_type->labelAr() }}</p>
        <p class="kick">{{ $menu->meal_type->label() }}</p>
        <h2 data-split>{{ $menu->name }}</h2>
        @if($menu->intro)<p class="muted">{{ $menu->intro }}</p>@endif
        <p class="m-hours">
          @if($menu->hoursText())<span>{{ __('Servi') }} <b>{{ $menu->hoursText() }}</b></span>@endif
          @if($menu->is_included_in_stay)<span><b>{{ __('Inclus') }}</b> {{ __('dans le prix de la chambre') }}</span>
          @elseif($menu->price_cents)<span><b>{{ \App\Domain\Pricing\Money::mad($menu->price_cents)->format() }}</b> {{ __('/ pers.') }}</span>@endif
        </p>
        @if($menu->booking_note)<p class="acc">{{ $menu->booking_note }}</p>@endif
      </div>
      <div>
        @foreach($menu->sections as $section)
          <div class="m-sec">
            <h3>{{ $section->name }}</h3>
            @foreach($section->items as $item)
              <div class="m-item @unless($item->is_available) off @endunless">
                <span class="n">{{ $item->name }}
                  @if($item->tags)<span class="t">@foreach($item->tags as $t)<i>{{ __(\App\Models\MenuItem::TAGS[$t] ?? $t) }}</i>@endforeach</span>@endif
                  @if($item->description)<small>{{ $item->description }}</small>@endif
                  @unless($item->is_available)<small>{{ __('Indisponible aujourd\'hui') }}</small>@endunless
                </span>
                @if($item->price_cents)<span class="p">{{ \App\Domain\Pricing\Money::mad($item->price_cents)->format() }}</span>@endif
              </div>
            @endforeach
          </div>
        @endforeach
      </div>
    </article>
  @empty
    <p class="empty">{{ __('La carte arrive bientôt.') }}</p>
  @endforelse
</div></section>
</x-layouts.lanternes>
