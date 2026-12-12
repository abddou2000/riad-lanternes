<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>{{ __('Paiement sécurisé') }}</title></head>
<body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#0c1220;color:#f4eee2">
<form method="post" action="{{ $action }}" id="cmi">
  @foreach($fields as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
  <p>{{ __('Redirection vers la page de paiement sécurisée de la banque…') }}</p>
  <noscript><button type="submit">{{ __('Continuer') }}</button></noscript>
</form>
<script>document.getElementById('cmi').submit();</script>
</body></html>
