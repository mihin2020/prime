<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use App\Modules\Notifications\Mail\TemplatedMail;
use App\Modules\Notifications\Models\MailLog;
use App\Modules\Notifications\Models\MailTemplate;
use Illuminate\Support\Facades\Mail;

/** Rend un modèle d'e-mail éditable (variables {{x}}) et le met en file d'envoi, avec journal (CDC §12.2). */
class MailService
{
    /** @param array<string, ?string> $vars */
    public function render(string $key, array $vars): ?array
    {
        $tpl = MailTemplate::query()->where('key', $key)->first();
        $default = DefaultTemplates::all()[$key] ?? null;
        if ($tpl !== null && ! $tpl->active) {
            return null;
        }
        $subject = $tpl?->subject ?? $default['subject'] ?? null;
        $body = $tpl?->body ?? $default['body'] ?? null;
        if ($subject === null || $body === null) {
            return null;
        }
        $vars = [...$this->baseVars(), ...$vars];
        $replace = fn (string $text): string => (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $m): string => (string) ($vars[$m[1]] ?? ''), $text);

        return ['subject' => trim($replace($subject)), 'body' => trim($replace($body))];
    }

    /** @param array<string, ?string> $vars */
    public function send(User $user, string $key, array $vars = []): bool
    {
        $rendered = $this->render($key, ['prenom' => $user->first_name ?: $user->name, 'nom' => $user->name, ...$vars]);
        if ($rendered === null || ! $user->email) {
            return false;
        }
        MailLog::query()->create(['user_id' => $user->id, 'to' => $user->email, 'template_key' => $key, 'subject' => $rendered['subject'], 'status' => 'queued']);
        Mail::to($user->email)->queue(new TemplatedMail($rendered['subject'], $rendered['body'], $key));

        return true;
    }

    /** @return array<string, string> */
    private function baseVars(): array
    {
        return [
            'site' => (string) (app(SettingsRepository::class)->get('site_name') ?: config('app.name')),
            'lien_espace' => url('/apprenant'),
        ];
    }
}
