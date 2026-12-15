<style>
    body { background: #ffffff; }
    .bar-top { left: {{ $w / 2 - 60 }}pt; top: 0; width: 120pt; height: 12pt; background: {{ $a }}; }
    .bar-bottom { left: {{ $w / 2 - 60 }}pt; bottom: 0; width: 120pt; height: 12pt; background: {{ $p }}; }
    .hairline { left: 30pt; top: 30pt; right: 30pt; bottom: 30pt; border: 0.6pt solid #D9DEE7; }
    .heading { color: {{ $p }}; letter-spacing: 7pt; font-weight: normal; font-size: 14pt; margin-top: 16pt; }
    .name { font-family: 'DejaVu Sans', sans-serif; }
    .rule { width: 46pt; }
    .seal { background: #ffffff; border: 2pt solid {{ $a }}; color: {{ $p }}; width: 64pt; height: 42pt; padding-top: 22pt; }
</style>
