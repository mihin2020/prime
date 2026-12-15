<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/** Gestion commune des erreurs HTTP : messages propres, détails techniques seulement dans les journaux. */
abstract class HttpProvider implements AiProvider
{
    protected function check(?Response $response, ?\Throwable $error = null): Response
    {
        if ($error instanceof ConnectionException || $response === null) {
            report($error ?? new \RuntimeException('Pas de réponse du fournisseur IA.'));
            throw new AiException('Le service d’IA ne répond pas pour le moment. Réessayez dans quelques instants.', 504, 'timeout');
        }
        if ($response->status() === 429) {
            throw new AiException('Le service d’IA est momentanément saturé. Réessayez dans quelques instants.', 503, 'rate_limited');
        }
        if (in_array($response->status(), [401, 403], true)) {
            throw new AiException('L’assistant IA est mal configuré. Contactez l’administrateur.', 502, 'auth');
        }
        if ($response->failed()) {
            \Log::warning('Erreur du fournisseur IA', ['provider' => $this->key(), 'status' => $response->status()]);
            throw new AiException('Le service d’IA a rencontré une erreur. Réessayez dans quelques instants.', 502, 'provider_error');
        }

        return $response;
    }

    protected function invalid(): AiException
    {
        return new AiException('La réponse du service d’IA est inexploitable. Réessayez.', 502, 'bad_response');
    }
}
