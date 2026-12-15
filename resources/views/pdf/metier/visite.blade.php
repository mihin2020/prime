<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Visite mystère</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1b2a4a}h1{font-size:20px;margin:0 0 4px}h2{font-size:14px;border-bottom:2px solid #b8860b;padding-bottom:3px;margin-top:22px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #d9dde5;padding:5px;text-align:left}th{background:#eef1f7}.muted{color:#6b7280}.big{font-size:26px;font-weight:bold}</style></head><body>
<p class="muted">PRIME RISE ACADEMY — Rapport CONFIDENTIEL de visite mystère</p>
<h1>{{ $visit->site_name }}</h1>
<p>Visite du {{ $visit->visit_date->format('d/m/Y') }}@if($visit->site_address) — {{ $visit->site_address }}@endif</p>
<p>Score global : <span class="big">{{ $visit->score_global !== null ? number_format($visit->score_global, 1, ',', ' ') : '—' }} %</span></p>
@foreach ($sections as $s)
<h2>{{ $s['label'] }} — {{ collect($visit->section_scores ?? [])->firstWhere('key', $s['key'])['score'] ?? '—' }} %</h2>
<table><thead><tr><th>Critère</th><th style="width:50px">Note /5</th><th>Commentaire</th></tr></thead><tbody>
@foreach ($s['criteria'] as $c)
<tr><td>{{ $c['label'] }}</td><td>{{ $answers[$c['key']]['note'] ?? '—' }}</td><td>{{ $answers[$c['key']]['comment'] ?? '' }}</td></tr>
@endforeach
</tbody></table>
@endforeach
@if ($visit->general_comment)<h2>Commentaire général</h2><p>{{ $visit->general_comment }}</p>@endif
<p class="muted">Document confidentiel : l’identité de l’évaluateur n’est pas communiquée au site visité.</p>
</body></html>
