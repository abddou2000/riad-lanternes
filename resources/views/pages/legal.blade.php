<x-layouts.lanternes :title="$title">
<x-lanternes.page-hero :title="$title" image="zellige" :plain="true" :crumbs="[$title => null]" />
<section class="sec"><div class="wrap prose">
  @if($body)
    @foreach(preg_split('/\n{2,}/', $body) as $para)<p>{{ $para }}</p>@endforeach
  @else
    <p>{{ __('Ce texte sera complété depuis l\'administration (Réglages).') }}</p>
  @endif
</div></section>
</x-layouts.lanternes>
