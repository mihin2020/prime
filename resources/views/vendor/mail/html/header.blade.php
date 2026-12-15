@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{-- Le logo n'est visible par les destinataires que si le site est en ligne. --}}
@if (app()->isProduction())
<img src="{{ url(app(\App\Core\Settings\Branding::class)->logoUrl()) }}" alt="" height="44" style="height: 44px; vertical-align: middle; background: #ffffff; border-radius: 8px; padding: 4px; margin-right: 10px;">
@endif
{{ trim($slot) }}
</a>
</td>
</tr>
