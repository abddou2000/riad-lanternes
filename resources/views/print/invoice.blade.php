@php /** @var \App\Models\Invoice $invoice */ $m = fn (int $c) => (new \App\Domain\Pricing\Money($c, $invoice->currency))->format(); $s = $invoice->seller; $c = $invoice->customer; @endphp
<x-print.layout :title="'Facture '.$invoice->number">
<header>
  <div>
    <p class="brand">{{ $s['name'] }}</p>
    <p class="mut">{{ $s['address'] }}<br>{{ $s['phone'] }} · {{ $s['email'] }}</p>
  </div>
  <div style="text-align:right">
    <h1>Facture</h1>
    <p><b>N° {{ $invoice->number }}</b><br><span class="mut">Date : {{ $invoice->issued_at->format('d/m/Y') }}</span></p>
  </div>
</header>
<section class="grid">
  <div><h2>Client</h2><p><b>{{ $c['name'] }}</b><br>{{ $c['email'] }}@if(!empty($c['phone']))<br>{{ $c['phone'] }}@endif @if(!empty($c['country']))<br>{{ $c['country'] }}@endif</p></div>
  <div><h2>Séjour</h2><p>Réservation {{ $c['reference'] }}<br>{{ $invoice->booking->check_in->format('d/m/Y') }} → {{ $invoice->booking->check_out->format('d/m/Y') }}<br>{{ $invoice->booking->adults }} adulte(s)@if($invoice->booking->children), {{ $invoice->booking->children }} enfant(s)@endif</p></div>
</section>
<table>
  <thead><tr><th>Désignation</th><th class="n">Qté</th><th class="n">Prix unitaire TTC</th><th class="n">Total TTC</th></tr></thead>
  <tbody>
    @foreach($invoice->lines as $l)
      <tr><td>{{ $l['label'] }}</td><td class="n">{{ $l['quantity'] }}</td><td class="n">{{ $m($l['unit_cents']) }}</td><td class="n">{{ $m($l['total_cents']) }}</td></tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr><td colspan="3" class="n">Total HT</td><td class="n">{{ $invoice->net()->format() }}</td></tr>
    <tr><td colspan="3" class="n">TVA {{ rtrim(rtrim(number_format($invoice->vat_rate_bp / 100, 2, ',', ''), '0'), ',') }} %</td><td class="n">{{ $invoice->vat()->format() }}</td></tr>
    <tr class="total"><td colspan="3" class="n">Total TTC</td><td class="n">{{ $invoice->total()->format() }}</td></tr>
  </tfoot>
</table>
<p class="mut"><small>Taxe de séjour non incluse, réglée sur place selon le barème communal.</small></p>
<footer>
  {{ $s['name'] }}
  @if($s['ice']) · ICE {{ $s['ice'] }}@endif @if($s['if']) · IF {{ $s['if'] }}@endif @if($s['rc']) · RC {{ $s['rc'] }}@endif @if($s['tp']) · TP {{ $s['tp'] }}@endif
  @if(! $s['ice'])<br><span class="acc">Identifiants légaux à compléter dans Réglages → Facturation.</span>@endif
</footer>
</x-print.layout>
