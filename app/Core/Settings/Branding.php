<?php

declare(strict_types=1);

namespace App\Core\Settings;

use Illuminate\Support\Facades\Storage;

/** Logo du site : fichier choisi dans les paramètres, sinon logo livré avec la plateforme. */
class Branding
{
    private const DEFAULT = 'images/logo.png';

    public function __construct(private readonly SettingsRepository $settings) {}

    /** Adresse du logo pour les pages (chemin relatif au site). */
    public function logoUrl(): string
    {
        $path = $this->path();

        return $path !== null ? '/storage/'.$path : '/'.self::DEFAULT;
    }

    public function isCustom(): bool
    {
        return $this->path() !== null;
    }

    /** Logo intégré aux PDF et aux e-mails (image en base64). */
    public function logoDataUri(): ?string
    {
        $path = $this->path();
        $file = $path !== null ? Storage::disk('public')->path($path) : public_path(self::DEFAULT);
        if (! is_file($file)) {
            return null;
        }
        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml', 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
    }

    private function path(): ?string
    {
        $path = (string) $this->settings->get('logo_path', '');

        return $path !== '' && Storage::disk('public')->exists($path) ? $path : null;
    }
}
