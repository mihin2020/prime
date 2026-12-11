{{-- Facture / facture d'acompte / de solde / avoir (INV-01 à 03), rendue par dompdf. --}}
@php($fcfa = fn ($v) => number_format((int) $v, 0, ',', ' ').' FCFA')
@php($isCredit = $invoice->type->value === 'credit_note')
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $invoice->number }}</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #13213A; }
    .navy { color: #0A325D; } .gold { color: #8A6516; } .muted { color: #55627A; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .title { font-size: 20px; font-weight: bold; color: #0A325D; margin: 0; }
    .band { background: #0A325D; color: #fff; padding: 8px 12px; font-size: 11px; }
    .box { border: 1px solid #DCE6F2; border-radius: 6px; padding: 10px 12px; }
    .lines th { background: #EEF3F9; color: #0A325D; text-align: left; padding: 7px 8px; font-size: 10px; border-bottom: 1px solid #DCE6F2; }
    .lines td { padding: 7px 8px; border-bottom: 1px solid #E2E8F0; }
    .r { text-align: right; }
    .totals td { padding: 5px 8px; }
    .grand td { font-size: 13px; font-weight: bold; color: #0A325D; border-top: 2px solid #C19537; padding-top: 8px; }
    .foot { position: fixed; bottom: -8px; left: 0; right: 0; font-size: 8.5px; color: #55627A; border-top: 1px solid #E2E8F0; padding-top: 6px; text-align: center; }
</style>
</head>
<body>
<table class="head">
    <tr>
        <td style="width:55%">
            @if ($logo)<img src="{{ $logo }}" alt="" style="height:46px;margin-bottom:6px">@endif
            <div style="font-size:13px;font-weight:bold" class="navy">{{ $seller['legal_name'] }}</div>
            <div class="muted">{{ $seller['address'] }}</div>
            <div class="muted">{{ $seller['phone'] }} · {{ $seller['email'] }}</div>
            <div class="muted">IFU : {{ $seller['ifu'] }} · RCCM : {{ $seller['rccm'] }}</div>
            <div class="muted">Régime fiscal : {{ $seller['tax_regime'] }}</div>
        </td>
        <td style="width:45%;text-align:right">
            <p class="title">{{ mb_strtoupper($invoice->type->label()) }}</p>
            <div style="font-size:12px;font-weight:bold;margin-top:4px">N° {{ $invoice->number }}</div>
            <div class="muted">Émise le {{ $invoice->issued_at->format('d/m/Y') }}</div>
            <div class="muted">Commande {{ $order->reference }}</div>
            @if ($invoice->payment_id && ! $isCredit)<div class="muted">Acquittée</div>@endif
        </td>
    </tr>
</table>

<table style="margin-top:16px">
    <tr>
        <td style="width:50%"></td>
        <td style="width:50%" class="box">
            <div class="gold" style="font-size:9px;letter-spacing:.08em">FACTURÉ À</div>
            <div style="font-weight:bold;font-size:11.5px">{{ $billing['organization'] ?? null ?: $billing['name'] }}</div>
            @if (! empty($billing['organization']))<div>{{ $billing['name'] }}</div>@endif
            <div>{{ $billing['address'] ?? '' }}</div>
            <div>{{ $billing['city'] ?? '' }} ({{ $billing['country'] ?? '' }})</div>
            @if (! empty($billing['ifu']))<div>IFU : {{ $billing['ifu'] }}</div>@endif
            <div class="muted">{{ $billing['email'] ?? '' }}</div>
        </td>
    </tr>
</table>

<table class="lines" style="margin-top:18px">
    <thead>
        <tr><th style="width:52%">Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire HT</th><th class="r">Remise</th><th class="r">Total HT</th></tr>
    </thead>
    <tbody>
        @foreach ($invoice->lines as $line)
            <tr>
                <td>{{ $line['label'] }}</td>
                <td class="r">{{ $line['quantity'] }}</td>
                <td class="r">{{ $fcfa($line['unit_price']) }}</td>
                <td class="r">{{ $line['discount'] ? '−'.$fcfa($line['discount']) : '—' }}</td>
                <td class="r">{{ $fcfa($line['total']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals" style="margin-top:10px">
    <tr><td style="width:60%"></td><td>Total HT</td><td class="r">{{ $isCredit ? '−' : '' }}{{ $fcfa($invoice->subtotal_amount) }}</td></tr>
    <tr><td></td><td>Taxe ({{ rtrim(rtrim(number_format($invoice->tax_rate_bp / 100, 2, ',', ''), '0'), ',') }} %)</td><td class="r">{{ $isCredit ? '−' : '' }}{{ $fcfa($invoice->tax_amount) }}</td></tr>
    <tr class="grand"><td></td><td>{{ $isCredit ? 'Total de l’avoir TTC' : 'Total TTC' }}</td><td class="r">{{ $isCredit ? '−' : '' }}{{ $fcfa($invoice->total_amount) }}</td></tr>
</table>

@if ($taxNote)
    <p class="muted" style="margin-top:14px">{{ $taxNote }}</p>
@endif
@if ($invoice->notes)
    <p style="margin-top:8px">{{ $invoice->notes }}</p>
@endif

<div class="band" style="margin-top:22px">Former • Accompagner • Transformer</div>

<div class="foot">
    {{ $seller['legal_name'] }} · {{ $seller['address'] }} · IFU {{ $seller['ifu'] }} · RCCM {{ $seller['rccm'] }} — Document émis électroniquement, non modifiable.
</div>
</body>
</html>
