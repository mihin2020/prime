<?php

declare(strict_types=1);

namespace App\Modules\Certificats;

use App\Core\Events\LearningCompleted;
use App\Core\Modules\BaseModuleServiceProvider;
use App\Modules\Certificats\Listeners\IssueCertificateOnLearningCompleted;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

/** Module « Certificats et attestations » (CDC §9.5). */
class CertificatsServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'certificats';

    /** Vérifications publiques autorisées par minute et par adresse IP. */
    public const VERIFY_PER_MINUTE = 20;

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath('resources/views'), 'certificats');

        // L'écouteur vérifie lui-même que le module est actif.
        Event::listen(LearningCompleted::class, IssueCertificateOnLearningCompleted::class);

        // Vérification publique limitée en débit (anti-énumération, CRT-05).
        RateLimiter::for('certificate-verify', fn (Request $request) => Limit::perMinute(self::VERIFY_PER_MINUTE)->by($request->ip()));
    }
}
