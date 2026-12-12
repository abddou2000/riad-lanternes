@props(['current' => 1])
<ol class="steps" aria-label="{{ __('Étapes de réservation') }}">
  @foreach(['Dates', 'Chambre', 'Coordonnées', 'Confirmation'] as $i => $label)
    <li @class(['done' => $i + 1 < $current]) @if($i + 1 === $current) aria-current="step" @endif><b>{{ $i + 1 }}</b>{{ __($label) }}</li>
  @endforeach
</ol>
