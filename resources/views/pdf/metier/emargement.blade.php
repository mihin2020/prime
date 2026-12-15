<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Émargement</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1b2a4a}h1{font-size:20px;margin:0 0 4px}h2{font-size:14px;border-bottom:2px solid #b8860b;padding-bottom:3px;margin-top:22px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #d9dde5;padding:5px;text-align:left}th{background:#eef1f7}.muted{color:#6b7280}.big{font-size:26px;font-weight:bold}</style></head><body>
<h1>Feuille d’émargement — {{ $session->title }}</h1>
<p>{{ $session->starts_at->format('d/m/Y H:i') }} — {{ $session->location }} — Animateur : {{ $session->facilitator ?? '—' }}</p>
<table><thead><tr><th>Participant</th><th>E-mail</th><th>Présence</th><th>Horodatage de signature</th></tr></thead><tbody>
@foreach ($session->participants as $p)
<tr><td>{{ $p->name }}</td><td>{{ $p->email }}</td><td>{{ $p->signed_at ? 'Signé' : '' }}</td><td>{{ $p->signed_at?->format('d/m/Y H:i') }}</td></tr>
@endforeach
</tbody></table></body></html>
