@php
    $days = $this->days();
    ['units' => $units, 'cells' => $cells] = $this->grid();
    $todayStr = now()->toDateString();
    $dayKeys = array_map(fn ($d) => $d->toDateString(), $days);
@endphp
<x-filament-panels::page>
    {{-- styles communs une seule fois (au lieu de les répéter dans chaque case : page 3x plus légère) --}}
    <style>
        .pl-cell{padding:2px;text-align:center}
        .pl-cell>a,.pl-cell>span{display:block;border-radius:4px;padding:.3rem .15rem}
        .pl-cell>a{color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:3.4rem}
        .pl-cell>span.b{color:#fff}
        .pl-cell>span.e{opacity:.25}
        .pl-row{border-top:1px solid rgba(127,127,127,.2)}
        .dark .pl-unit{background:#18181b;color:#f4f4f5}
        .dark [data-testid=planning] input[type=date],.dark input[type=date]{color-scheme:dark}
        .pl-unit{position:sticky;left:0;text-align:left;padding:.4rem .5rem;font-weight:500;background:var(--gray-50,#f9fafb);color:#111}
    </style>
    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
        <x-filament::button color="gray" size="sm" wire:click="shift(-7)" icon="heroicon-m-chevron-left">7 jours</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="today">Aujourd'hui</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="shift(7)" icon="heroicon-m-chevron-right" icon-position="after">7 jours</x-filament::button>
        <input type="date" wire:model.live="start" aria-label="Début" style="border:1px solid #d1d5db;border-radius:.5rem;padding:.25rem .5rem;font-size:.875rem;background:transparent">
        <span style="margin-left:auto;display:flex;gap:.75rem;font-size:.75rem;flex-wrap:wrap">
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#f59e0b;border-radius:2px"></i> À confirmer</span>
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#16a34a;border-radius:2px"></i> Confirmée</span>
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#2563eb;border-radius:2px"></i> Client présent</span>
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#6b7280;border-radius:2px"></i> Terminée</span>
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#7c3aed;border-radius:2px"></i> Airbnb / Booking</span>
            <span><i style="display:inline-block;width:.7rem;height:.7rem;background:#9f1239;border-radius:2px"></i> Fermée</span>
        </span>
    </div>

    <div style="overflow-x:auto;border:1px solid rgba(127,127,127,.25);border-radius:.75rem" data-testid="planning">
        <table style="border-collapse:collapse;font-size:.75rem;min-width:100%">
            <thead>
                <tr>
                    <th class="pl-unit" style="z-index:1;padding:.5rem;min-width:11rem">Chambre · unité</th>
                    @foreach ($days as $d)
                        <th style="padding:.35rem .2rem;min-width:3.2rem;text-align:center;font-weight:500;{{ $d->toDateString() === $todayStr ? 'background:#fef3c7;color:#111;border-radius:.3rem' : '' }}{{ $d->isWeekend() ? ';opacity:.75' : '' }}">
                            {{ $d->locale('fr')->isoFormat('dd') }}<br><strong>{{ $d->format('d/m') }}</strong>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr class="pl-row">
                        <th class="pl-unit">
                            {{ $unit->room?->name ?? '—' }} <span style="opacity:.6">· {{ $unit->code }}</span>
                            @if ($unit->status->value !== 'active')<br><span style="color:#b45309">{{ $unit->status->label() }}</span>@endif
                        </th>
                        @foreach ($dayKeys as $dk)
                            @php $c = $cells[$unit->id][$dk] ?? null; @endphp
                            <td class="pl-cell">@if ($c)@if ($c['url'])<a href="{{ $c['url'] }}" title="{{ $c['title'] }}" style="background:{{ $c['color'] }}">{{ $c['label'] }}</a>@else<span class="b" title="{{ $c['title'] }}" style="background:{{ $c['color'] }}">{{ $c['label'] }}</span>@endif @else<span class="e">·</span>@endif</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($days) + 1 }}" style="padding:1rem">Aucune chambre.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
