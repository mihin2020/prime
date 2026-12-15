{{-- Certificat / attestation A4 (CRT-01 à CRT-05), rendu par dompdf. Maquette ApprenantCertificats. --}}
@php
    $p = $template->primary_color;
    $a = $template->accent_color;
    // Dimensions de la page en points (A4 : 842 × 595).
    $w = $landscape ? 842 : 595;
    $h = $landscape ? 595 : 842;
    $corner = $landscape ? 150 : 120;
    $design = $template->design?->value ?? 'classique';
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $data['number'] }}</title>
<style>
    @page { margin: 0; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #13213A; background: #FBF7EE; width: {{ $w }}pt; height: {{ $h }}pt; }
    .abs { position: absolute; }
    .frame1 { left: 14pt; top: 14pt; right: 14pt; bottom: 14pt; border: 2pt solid {{ $a }}; }
    .frame2 { left: 22pt; top: 22pt; right: 22pt; bottom: 22pt; border: 0.8pt solid #E9D3A3; }
    .tri-tl { left: 0; top: 0; width: 0; height: 0; border-top: {{ $corner }}pt solid {{ $p }}; border-right: {{ $corner }}pt solid transparent; }
    .tri-br { right: 0; bottom: 0; width: 0; height: 0; border-bottom: {{ $corner }}pt solid {{ $p }}; border-left: {{ $corner }}pt solid transparent; }
    .content { left: 70pt; right: 70pt; top: {{ $landscape ? 46 : 90 }}pt; text-align: center; }
    .heading { letter-spacing: 4pt; font-size: 12pt; color: #8A6516; font-weight: bold; margin-top: 8pt; }
    .awarded { font-size: 11pt; color: #55627A; margin-top: 10pt; }
    .name { font-family: 'DejaVu Serif', serif; font-size: {{ $landscape ? 32 : 28 }}pt; color: {{ $p }}; margin-top: 6pt; }
    .rule { width: 260pt; height: 1.6pt; background: {{ $a }}; margin: 10pt auto 0 auto; }
    .body { font-size: 11.5pt; line-height: 1.55; margin: 12pt auto 0 auto; width: {{ $landscape ? 520 : 420 }}pt; }
    .body strong { font-size: 13pt; color: {{ $p }}; }
    .details { font-size: 10pt; color: #55627A; margin-top: 6pt; }
    .compliance { font-size: 8.5pt; color: #8A6516; font-style: italic; margin-top: 6pt; }
    .foot { left: 70pt; right: 70pt; bottom: {{ $landscape ? 40 : 70 }}pt; }
    .foot table { width: 100%; border-collapse: collapse; }
    .foot td { vertical-align: bottom; font-size: 8.5pt; }
    .sigline { width: 230pt; border-top: 0.8pt solid #13213A; padding-top: 3pt; text-align: center; }
    .seal { width: 68pt; height: 44pt; padding-top: 24pt; margin: 0 auto; border-radius: 34pt; background: {{ $a }}; color: #061E3A; text-align: center; line-height: 1.2; }
    .seal b, .seal span { display: block; }
    .seal b { font-size: 10pt; }
    .seal span { font-size: 6pt; font-weight: bold; }
    .logo { height: 58pt; background: #ffffff; padding: 4pt 8pt; border-radius: 8pt; }
    .revoked { left: 0; right: 0; top: {{ $h / 2 - 40 }}pt; text-align: center; font-size: 54pt; font-weight: bold; color: #B42318; opacity: 0.18; }
    .preview { right: 30pt; top: 30pt; font-size: 8pt; color: #B42318; }
</style>
@include('pdf.certificats.designs.'.$design)
</head>
<body>
@include('pdf.certificats.designs.'.$design.'-decor')

<div class="abs content">
    @if ($logo)<img class="logo" src="{{ $logo }}" alt="">@endif
    <div class="heading">{{ mb_strtoupper($template->heading) }}</div>
    <div class="awarded">{{ $awardedTo }}</div>
    <div class="name">{{ $data['holder_name'] }}</div>
    <div class="rule"></div>
    <div class="body">{!! $bodyHtml !!}</div>
    @if (count($details))
        <div class="details">{{ implode(' · ', $details) }}</div>
    @endif
    @if (! empty($data['compliance_note']))
        <div class="compliance">{{ $data['compliance_note'] }}</div>
    @endif
</div>

<div class="abs foot">
    <table>
        <tr>
            <td style="width:40%;text-align:left">
                <div style="width:230pt;text-align:center">
                    @if ($signature)
                        <img class="signature" src="{{ $signature }}" alt="" style="max-height:42pt;max-width:150pt">
                    @elseif ($template->signatory_name)
                        <div style="font-family:'DejaVu Serif',serif;font-style:italic;font-size:12pt;color:{{ $p }}">{{ $template->signatory_name }}</div>
                    @endif
                </div>
                <div class="sigline">{{ $template->signatory_name }}@if ($template->signatory_title), {{ mb_strtolower($template->signatory_title) }}@endif</div>
            </td>
            <td style="width:20%;text-align:center">
                <div class="seal"><b>PRIME</b><span>RISE ACADEMY</span></div>
            </td>
            <td style="width:40%;text-align:right">
                <table style="width:auto;margin-left:auto"><tr>
                    <td style="text-align:right;padding-right:8pt;font-size:8.5pt;line-height:1.5">
                        N° {{ $data['number'] }}<br>
                        Délivré le {{ $dateLabel }}<br>
                        Code de vérification : <b>{{ $data['code'] }}</b><br>
                        <span style="color:#55627A;font-size:7pt">{{ preg_replace('#^https?://#', '', $data['verify_url']) }}</span>
                    </td>
                    <td><img src="{{ $qr }}" alt="qr" style="width:64pt;height:64pt"></td>
                </tr></table>
            </td>
        </tr>
    </table>
</div>

@if (! empty($data['revoked']))
    <div class="abs revoked">RÉVOQUÉ</div>
@endif
@if (! empty($data['preview']))
    <div class="abs preview">Aperçu · données fictives</div>
@endif
</body>
</html>
