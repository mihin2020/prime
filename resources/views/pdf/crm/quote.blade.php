<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $quote->number }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a2433; }
    h1 { color: #0A325D; font-size: 22px; margin: 0; }
    .bar { border-bottom: 3px solid #C19537; padding-bottom: 10px; margin-bottom: 18px; }
    .muted { color: #6b7686; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th { background: #0A325D; color: #fff; text-align: left; padding: 6px; font-size: 10px; }
    td { padding: 6px; border-bottom: 1px solid #e3e7ee; }
    .r { text-align: right; }
    .tot td { border: 0; }
    .grand td { font-weight: bold; color: #0A325D; border-top: 2px solid #C19537; font-size: 13px; }
    .box { background: #f6f1e4; padding: 8px; margin-top: 16px; }
</style>
</head>
<body>
<div class="bar">
    @if ($logo)<img src="{{ $logo }}" alt="" style="height:46px;margin-bottom:6px">@endif
    <h1>PRIME RISE ACADEMY</h1>
    <span class="muted">Devis {{ $quote->number }} · émis le {{ ($quote->sent_at ?? $quote->created_at)->format('d/m/Y') }} · valable jusqu'au {{ $quote->valid_until->format('d/m/Y') }}</span>
</div>
<p><b>Client :</b> {{ $quote->organization->name }}@if($quote->organization->city), {{ $quote->organization->city }}@endif<br>
<b>Objet :</b> {{ $quote->title }}</p>
<table>
    <thead><tr><th>Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire HT</th><th class="r">Remise</th><th class="r">Total HT</th></tr></thead>
    <tbody>
    @foreach ($quote->lines as $line)
        <tr>
            <td>{{ $line->description }}</td>
            <td class="r">{{ $line->quantity }}</td>
            <td class="r">{{ number_format($line->unit_price, 0, ',', ' ') }} FCFA</td>
            <td class="r">{{ $line->discount_percent }} %</td>
            <td class="r">{{ number_format($line->total, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endforeach
    </tbody>
</table>
<table class="tot" style="width: 55%; margin-left: 45%;">
    <tr><td>Total HT</td><td class="r">{{ number_format($quote->subtotal_amount, 0, ',', ' ') }} FCFA</td></tr>
    <tr><td>Taxe ({{ rtrim(rtrim(number_format($quote->tax_rate_bp / 100, 2, ',', ''), '0'), ',') }} %)</td><td class="r">{{ number_format($quote->tax_amount, 0, ',', ' ') }} FCFA</td></tr>
    <tr class="grand"><td>Total à payer</td><td class="r">{{ number_format($quote->total_amount, 0, ',', ' ') }} FCFA</td></tr>
</table>
@if ($quote->terms)
    <div class="box"><b>Conditions</b><br>{!! nl2br(e($quote->terms)) !!}</div>
@endif
</body>
</html>