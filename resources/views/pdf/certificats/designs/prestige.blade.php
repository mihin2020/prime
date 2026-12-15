<style>
    body { background: {{ $p }}; color: #F4EEE0; }
    .frame1 { left: 18pt; top: 18pt; right: 18pt; bottom: 18pt; border: 3pt solid {{ $a }}; }
    .frame2 { left: 27pt; top: 27pt; right: 27pt; bottom: 27pt; border: 0.8pt solid {{ $a }}; }
    .gem { width: 14pt; height: 14pt; background: {{ $a }}; }
    .heading { color: {{ $a }}; font-size: 15pt; }
    .awarded, .details { color: #C9D3E3; }
    .name { color: #ffffff; }
    .body strong { color: {{ $a }}; }
    .compliance { color: {{ $a }}; }
    .foot, .foot td div { color: #F4EEE0 !important; }
    .foot span { color: #C9D3E3 !important; }
    .sigline { border-top-color: {{ $a }}; }
    .seal { color: {{ $p }}; }
    .foot img[alt="qr"] { background: #ffffff; padding: 3pt; }
    .signature { background: #ffffff; padding: 3pt 8pt; border-radius: 6pt; }
</style>
<style>.seal span { color: {{ $p }} !important; }</style>
