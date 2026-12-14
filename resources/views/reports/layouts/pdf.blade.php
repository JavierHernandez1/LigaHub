<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8">
<title>{{ $title }}</title>
<style>
@page { margin: 70px 35px 52px; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #172019; line-height: 1.5; }
header { position: fixed; top: -48px; left: 0; right: 0; border-bottom: 3px solid #a8cf00; padding-bottom: 8px; }
.brand { font-size: 18px; font-weight: bold; color: #172019; }
.accent { color: #506700; } .muted { color: #535c56; }
footer { position: fixed; bottom: -30px; font-size: 8px; color: #535c56; }
h1 { font-size: 20px; margin: 8px 0; } h2 { font-size: 13px; margin: 18px 0 8px; color: #242d7d; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 10px 0 18px; }
th { background: #18251e; color: #ffffff; padding: 7px 5px; text-align: left; }
td { padding: 7px 5px; border-bottom: 1px solid #d5ded8; vertical-align: top; overflow-wrap: break-word; }
tr { page-break-inside: avoid; } thead { display: table-header-group; }
.page-break { page-break-before: always; } .number { text-align: right; }
</style></head><body>
<header><span class="brand">Liga<span class="accent">Hub</span></span> <span class="muted">{{ __('Fútbol amateur') }}</span></header>
<footer>{{ __('Generado') }} {{ $generatedAt->format('d/m/Y H:i') }} ({{ config('app.timezone') }}) · LigaHub</footer>
<h1>{{ $title }}</h1><p class="muted">{{ $competition->name }} · {{ $season->name }}</p>
@yield('content')
</body></html>
