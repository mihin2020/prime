<style>
    body { background: #ffffff; }
    .band-top { left: 0; top: 0; width: {{ $w }}pt; height: {{ $landscape ? 128 : 168 }}pt; background: {{ $p }}; }
    .band-rule { left: 0; top: {{ $landscape ? 128 : 168 }}pt; width: {{ $w }}pt; height: 5pt; background: {{ $a }}; }
    .band-bottom { left: 0; bottom: 0; width: {{ $w }}pt; height: 14pt; background: {{ $p }}; }
    .content { top: {{ $landscape ? 22 : 48 }}pt; }
    .logo { height: 50pt; }
    .heading { color: #ffffff; font-size: 15pt; margin-top: 10pt; }
    .awarded { margin-top: {{ $landscape ? 30 : 46 }}pt; }
    .rule { width: 90pt; height: 3pt; }
    .foot { bottom: {{ $landscape ? 34 : 60 }}pt; left: 46pt; right: 46pt; }
</style>
