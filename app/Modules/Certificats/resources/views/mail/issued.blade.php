{{-- E-mail « certificate_issued » (maquette Emails3) : bandeau marine, médaille, bouton or, numéro vérifiable. --}}
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="margin:0;background:#E9EEF5;font-family:Poppins,Arial,sans-serif;color:#13213A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#E9EEF5;padding:24px 0"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:6px;overflow:hidden">
    <tr><td style="background:#0A325D;padding:20px 32px">
        <b style="color:#ffffff;font-size:15px;letter-spacing:.03em">{{ $siteName }}</b>
    </td></tr>
    <tr><td style="padding:32px;font-size:15px;line-height:1.65;text-align:center">
        <table role="presentation" align="center" cellpadding="0" cellspacing="0"><tr><td style="width:72px;height:72px;border-radius:36px;background:#F7EEDA;color:#8A6516;text-align:center;font-size:30px;font-weight:700">&#9733;</td></tr></table>
        <h1 style="font-size:24px;margin:14px 0 8px">{{ $title }}</h1>
        <p style="margin:0 0 20px">{{ $sentence }}</p>
        <p style="margin:0 0 20px"><a href="{{ $url }}" style="display:inline-block;padding:12px 22px;border-radius:999px;background:#C19537;color:#061E3A;font-weight:600;text-decoration:none">{{ $button }}</a></p>
        <p style="margin:0;color:#55627A;font-size:13px">N° {{ $number }} · code de vérification {{ $code }}<br>vérifiable sur <a href="{{ $verifyUrl }}" style="color:#0A325D">{{ preg_replace('#^https?://#', '', $verifyUrl) }}</a></p>
    </td></tr>
    <tr><td style="background:#F6F8FB;padding:20px 32px;font-size:12px;color:#55627A;border-top:1px solid #E2E8F0">
        {{ $siteName }}@if ($siteAddress) · {{ $siteAddress }}@endif @if ($sitePhone) · {{ $sitePhone }}@endif<br>
        @if ($motto)<span style="color:#8A6516;font-style:italic">{{ $motto }}</span><br>@endif
        Vous recevez cet e-mail car vous avez un compte sur la plateforme.
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
