<?php

declare(strict_types=1);

namespace App\Modules\Cours\Services;

/**
 * Transforme une URL YouTube ou Vimeo en URL d'intégration (iframe). Toute autre adresse
 * est refusée : on n'intègre jamais une URL arbitraire dans la page.
 */
class VideoEmbed
{
    public static function provider(?string $url): ?string
    {
        return match (true) {
            self::youtubeId($url) !== null => 'youtube',
            self::vimeoId($url) !== null => 'vimeo',
            default => null,
        };
    }

    public static function embedUrl(?string $url): ?string
    {
        if ($id = self::youtubeId($url)) {
            return 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0';
        }
        if ($id = self::vimeoId($url)) {
            return 'https://player.vimeo.com/video/'.$id;
        }

        return null;
    }

    public static function youtubeId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $patterns = [
            '~^https?://(?:www\.|m\.)?youtube\.com/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})~',
            '~^https?://youtu\.be/([A-Za-z0-9_-]{11})~',
            '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~',
            '~^https?://(?:www\.|m\.)?youtube\.com/(?:shorts|live)/([A-Za-z0-9_-]{11})~',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $url, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    public static function vimeoId(?string $url): ?string
    {
        if ($url && preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{6,12})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
