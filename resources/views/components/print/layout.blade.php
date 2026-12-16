@props(['title'])
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $title }}</title>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Raleway:wght@400;700&display=swap" rel="stylesheet">
<style>
  :root{--ink:#14110f;--mut:#6b625a;--acc:#b5562e;--line:#e4ddd3}
  *{box-sizing:border-box}
  body{margin:0;background:#f4eee2;color:var(--ink);font:15px/1.5 Raleway,system-ui,-apple-system,"Segoe UI",sans-serif}
  .sheet{max-width:820px;margin:32px auto;background:#fff;padding:56px 60px;box-shadow:0 10px 40px rgba(0,0,0,.08)}
  header{display:flex;justify-content:space-between;gap:24px;border-bottom:2px solid var(--ink);padding-bottom:20px;margin-bottom:28px}
  h1{font:600 2.2rem "Cormorant Garamond",Georgia,serif;margin:0 0 4px}
  .brand{font:600 1.7rem "Cormorant Garamond",Georgia,serif;margin:0}
  .mut{color:var(--mut)} .acc{color:var(--acc)} small{font-size:.82rem}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px}
  .grid h2{font-size:.75rem;letter-spacing:.12em;text-transform:uppercase;color:var(--mut);margin:0 0 6px}
  table{width:100%;border-collapse:collapse;margin:8px 0 20px}
  th,td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
  th{font-size:.75rem;letter-spacing:.08em;text-transform:uppercase;color:var(--mut)}
  td.n,th.n{text-align:right;white-space:nowrap}
  tfoot td{border:0;padding:6px 8px} tfoot tr.total td{font-weight:700;font-size:1.1rem;border-top:2px solid var(--ink);padding-top:12px}
  footer{margin-top:36px;padding-top:16px;border-top:1px solid var(--line);font-size:.82rem;color:var(--mut)}
  .bar{max-width:820px;margin:16px auto 0;display:flex;gap:10px;justify-content:flex-end}
  .bar button,.bar a{font:inherit;border:1px solid var(--ink);background:var(--ink);color:#fff;border-radius:999px;padding:8px 18px;cursor:pointer;text-decoration:none}
  .bar a{background:transparent;color:var(--ink)}
  @media print{body{background:#fff}.sheet{box-shadow:none;margin:0;padding:0;max-width:none}.bar{display:none}@page{margin:16mm}}
  @media (max-width:640px){.sheet{padding:28px 20px;margin:0}.grid{grid-template-columns:1fr}header{flex-direction:column}}
</style>
</head>
<body>
<div class="bar">{{ $actions ?? '' }}<button type="button" onclick="window.print()">{{ __('Imprimer / enregistrer en PDF') }}</button></div>
<main class="sheet">{{ $slot }}</main>
</body>
</html>
