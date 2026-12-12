@php
    $days = $this->days();
    ['units' => $units, 'cells' => $cells] = $this->grid();
    $todayStr = now()->toDateString();
@endphp
<x-filament-panels::page>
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
                    <th style="position:sticky;left:0;z-index:1;text-align:left;padding:.5rem;min-width:11rem;background:var(--gray-50,#f9fafb);color:#111">Chambre · unité</th>
                    @foreach ($days as $d)
                        <th style="padding:.35rem .2rem;min-width:3.2rem;text-align:center;font-weight:500;{{ $d->toDateString() === $todayStr ? 'background:#fef3c7;color:#111' : '' }}{{ $d->isWeekend() ? ';opacity:.75' : '' }}">
                            {{ $d->locale('fr')->isoFormat('dd') }}<br><strong>{{ $d->format('d/m') }}</strong>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr style="border-top:1px solid rgba(127,127,127,.2)">
                        <th style="position:sticky;left:0;text-align:left;padding:.4rem .5rem;font-weight:500;background:var(--gray-50,#f9fafb);color:#111">
                            {{ $unit->room?->name ?? '—' }} <span style="opacity:.6">· {{ $unit->code }}</span>
                            @if ($unit->status->value !== 'active')<br><span style="color:#b45309">{{ $unit->status->label() }}</span>@endif
                        </th>
                        @foreach ($days as $d)
                            @php $c = $cells[$unit->id][$d->toDateString()] ?? null; @endphp
                            <td style="padding:2px;text-align:center">
                                @if ($c)
                                    @if ($c['url'])
                                        <a href="{{ $c['url'] }}" title="{{ $c['title'] }}" style="display:block;background:{{ $c['color'] }};color:#fff;border-radius:4px;padding:.3rem .15rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:3.4rem">{{ $c['label'] }}</a>
                                    @else
                                        <span title="{{ $c['title'] }}" style="display:block;background:{{ $c['color'] }};color:#fff;border-radius:4px;padding:.3rem .15rem">{{ $c['label'] }}</span>
                                    @endif
                                @else
                                    <span style="display:block;padding:.3rem .15rem;opacity:.25">·</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($days) + 1 }}" style="padding:1rem">Aucune chambre.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
