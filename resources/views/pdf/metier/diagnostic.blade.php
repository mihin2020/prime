<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Diagnostic 360°</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1b2a4a}h1{font-size:20px;margin:0 0 4px}h2{font-size:14px;border-bottom:2px solid #b8860b;padding-bottom:3px;margin-top:22px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #d9dde5;padding:5px;text-align:left}th{background:#eef1f7}.muted{color:#6b7280}.big{font-size:26px;font-weight:bold}</style></head><body>
<p class="muted">PRIME RISE ACADEMY — Rapport de diagnostic 360°</p>
<h1>{{ $diagnostic->title }}</h1>
<p>{{ $diagnostic->client_name }} — {{ optional($diagnostic->completed_at)->format('d/m/Y') ?? 'en cours' }} — {{ $result['counts']['internal'] }} évaluation(s) interne(s), {{ $result['counts']['external'] }} externe(s)</p>
<p>Score global : <span class="big">{{ $result['global'] !== null ? number_format($result['global'], 2, ',', ' ') : '—' }} / 5</span></p>
@if ($radar)<p style="text-align:center"><img src="{{ $radar }}" width="340" height="340" alt="Radar"></p>@endif
<h2>Scores par dimension</h2>
<table><thead><tr><th>Dimension</th><th>Poids</th><th>Global</th><th>Interne</th><th>Externe</th><th>Écart</th></tr></thead><tbody>
@foreach ($result['dimensions'] as $d)
<tr><td>{{ $d['label'] }}</td><td>{{ $d['weight'] }}</td><td>{{ $d['all'] ?? '—' }}</td><td>{{ $d['internal'] ?? '—' }}</td><td>{{ $d['external'] ?? '—' }}</td><td>{{ $d['gap'] ?? '—' }}</td></tr>
@endforeach
</tbody></table>
<h2>Recommandations</h2>
<ul>@foreach ($recommendations as $r)<li>{{ $r }}</li>@endforeach</ul>
</body></html>
