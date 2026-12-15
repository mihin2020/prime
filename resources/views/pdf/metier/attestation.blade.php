<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Attestation de présence</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1b2a4a}h1{font-size:20px;margin:0 0 4px}h2{font-size:14px;border-bottom:2px solid #b8860b;padding-bottom:3px;margin-top:22px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #d9dde5;padding:5px;text-align:left}th{background:#eef1f7}.muted{color:#6b7280}.big{font-size:26px;font-weight:bold}</style></head><body style="text-align:center;padding-top:40px">
<p class="muted">PRIME RISE ACADEMY</p>
<h1 style="font-size:28px">Attestation de présence</h1>
<p style="font-size:14px;margin-top:40px">Il est attesté que</p>
<p style="font-size:24px"><b>{{ $participant->name }}</b></p>
<p style="font-size:14px">a participé à la session « {{ $session->title }} »<br>du {{ $session->starts_at->format('d/m/Y') }} à {{ $session->location }}.</p>
<p class="muted" style="margin-top:50px">Présence enregistrée le {{ $participant->signed_at?->format('d/m/Y à H:i') }}</p>
</body></html>
