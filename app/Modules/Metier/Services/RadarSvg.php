<?php

declare(strict_types=1);

namespace App\Modules\Metier\Services;

/** Radar SVG fait main (utilisé dans les rapports PDF ; la page web dispose du composant Vue équivalent). */
final class RadarSvg
{
    /**
     * @param  array<int, array{label: string, all: ?float, internal: ?float, external: ?float}>  $dimensions
     */
    public static function render(array $dimensions, int $size = 360): string
    {
        $n = count($dimensions);
        if ($n < 3) {
            return '';
        }
        $c = $size / 2;
        $r = $c - 60;
        $pt = fn (int $i, float $v): string => round($c + $r * ($v / 5) * sin(2 * M_PI * $i / $n), 1).','.round($c - $r * ($v / 5) * cos(2 * M_PI * $i / $n), 1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$size.' '.$size.'">';
        foreach ([1, 2, 3, 4, 5] as $level) {
            $svg .= '<polygon points="'.implode(' ', array_map(fn ($i) => $pt($i, $level), range(0, $n - 1))).'" fill="none" stroke="#d9dde5" stroke-width="1"/>';
        }
        foreach ($dimensions as $i => $d) {
            $svg .= '<line x1="'.$c.'" y1="'.$c.'" x2="'.explode(',', $pt($i, 5))[0].'" y2="'.explode(',', $pt($i, 5))[1].'" stroke="#d9dde5"/>';
            [$lx, $ly] = explode(',', $pt($i, 5.9));
            $svg .= '<text x="'.$lx.'" y="'.$ly.'" font-size="11" text-anchor="middle" fill="#1b2a4a">'.htmlspecialchars((string) $d['label'], ENT_QUOTES).'</text>';
        }
        foreach (['internal' => '#1b2a4a', 'external' => '#b8860b'] as $set => $color) {
            $points = array_map(fn ($i) => $pt($i, (float) ($dimensions[$i][$set] ?? 0)), range(0, $n - 1));
            $svg .= '<polygon points="'.implode(' ', $points).'" fill="'.$color.'" fill-opacity="0.18" stroke="'.$color.'" stroke-width="2"/>';
        }

        return $svg.'</svg>';
    }
}
