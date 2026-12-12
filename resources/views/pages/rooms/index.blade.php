<x-layouts.lanternes :title="__('Chambres et suite')" :description="__('Les chambres du riad : prix par nuit pour deux, petit-déjeuner inclus.')">
<x-lanternes.page-hero :kick="__('Chambres et suite')" image="suite" :title="__('Chaque porte a sa lumière.')" :crumbs="[__('Chambres') => null]">
  <x-slot:lead>{{ __('Prix par nuit pour deux, petit-déjeuner inclus. Réservez en direct : meilleur prix garanti.') }}</x-slot:lead>
</x-lanternes.page-hero>
<section class="sec"><div class="wrap">
  <div class="r-grid" data-stagger>
    @foreach($rooms as $room)
      <x-lanternes.room-card :room="$room" :href="lroute('rooms.show', $room)" sizes="(max-width:900px) 90vw, 30vw">
        <span class="rc-cta">{{ __('Voir la chambre →') }}</span>
      </x-lanternes.room-card>
    @endforeach
  </div>
</div></section>
</x-layouts.lanternes>
