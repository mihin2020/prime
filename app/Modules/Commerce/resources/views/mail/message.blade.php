{{-- Gabarit des e-mails d'achat (maquette Emails2) : bandeau marine, corps, pied de page. --}}
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="margin:0;background:#E9EEF5;font-family:Poppins,Arial,sans-serif;color:#13213A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#E9EEF5;padding:24px 0"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:6px;overflow:hidden">
    <tr><td style="background:#0A325D;padding:20px 32px">
        <b style="color:#ffffff;font-size:15px;letter-spacing:.03em">{{ $siteName }}</b>
    </td></tr>
    <tr><td style="padding:32px;font-size:15px;line-height:1.65">
        @if (! empty($chip))
            <span style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;background:{{ $chip['tone'] === 'ok' ? '#E6F4EC' : ($chip['tone'] === 'err' ? '#FDECEA' : '#FBF7EE') }};color:{{ $chip['tone'] === 'ok' ? '#17703F' : ($chip['tone'] === 'err' ? '#B42318' : '#8A6516') }}">{{ $chip['label'] }}</span>
        @endif
        <h1 style="font-size:24px;margin:14px 0 12px">{{ $title }}</h1>
        @foreach ($paragraphs ?? [] as $p)
            <p style="margin:0 0 12px">{{ $p }}</p>
        @endforeach
        @if (! empty($rows))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;margin:8px 0 16px">
                @foreach ($rows as $row)
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #E2E8F0;{{ ! empty($row['strong']) ? 'font-weight:700;' : '' }}{{ ! empty($row['green']) ? 'color:#17703F;' : '' }}">{{ $row['label'] }}</td>
                        <td style="padding:8px 0;border-bottom:1px solid #E2E8F0;text-align:right;{{ ! empty($row['strong']) ? 'font-weight:700;' : '' }}{{ ! empty($row['green']) ? 'color:#17703F;' : '' }}">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
        @if (! empty($highlight))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF7EE;border:1px solid #F7EEDA;border-radius:12px;margin:8px 0 16px"><tr>
                <td style="padding:16px;font-size:14px">{{ $highlight['label'] }}<br><span style="color:#55627A;font-size:12px">{{ $highlight['sub'] }}</span></td>
                <td style="padding:16px;text-align:right;font-size:20px;font-weight:700;color:#0A325D">{{ $highlight['value'] }}</td>
            </tr></table>
        @endif
        @if (! empty($button))
            <p style="margin:18px 0"><a href="{{ $button['url'] }}" style="display:inline-block;padding:12px 22px;border-radius:999px;background:{{ ($button['tone'] ?? 'gold') === 'gold' ? '#C19537' : '#0A325D' }};color:{{ ($button['tone'] ?? 'gold') === 'gold' ? '#061E3A' : '#ffffff' }};font-weight:600;text-decoration:none">{{ $button['label'] }}</a></p>
        @endif
        @if (! empty($note))
            <p style="margin:0;color:#55627A;font-size:13px">{{ $note }}</p>
        @endif
    </td></tr>
    <tr><td style="background:#F6F8FB;padding:20px 32px;font-size:12px;color:#55627A;border-top:1px solid #E2E8F0">
        {{ $siteName }} · {{ $siteAddress }} · {{ $sitePhone }}<br>
        <span style="color:#8A6516;font-style:italic">{{ $motto }}</span><br>
        Vous recevez cet e-mail car vous avez un compte sur la plateforme.
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
