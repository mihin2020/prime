<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Core\Settings\Branding;
use App\Core\Settings\Setting;
use App\Core\Settings\SettingsRepository;
use App\Modules\AdminCore\Services\SettingsSchema;
use App\Modules\AdminCore\Services\SvgSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Paramètres généraux (CDC §13.4). Les secrets sont chiffrés et jamais renvoyés en clair. */
class SettingsController
{
    public function index(SettingsRepository $settings, Branding $branding): Response
    {
        $secretsSet = Setting::query()->where('is_secret', true)->get()->filter(fn (Setting $s): bool => ($s->value['v'] ?? '') !== '')->pluck('key')->all();
        $values = [];
        foreach (SettingsSchema::flat() as $key => $field) {
            if ($field['secret'] ?? false) {
                $values[$key] = '';

                continue;
            }
            $value = $settings->get($field['store'] ?? $key);
            $values[$key] = $field['type'] === 'boolean' ? (bool) ($value ?? ! in_array($key, ['maintenance_enabled', 'google_login_enabled'], true)) : (is_scalar($value) ? $value : '');
        }

        return Inertia::render('Admin/Parametres/Index', [
            'groups' => SettingsSchema::groups(),
            'values' => $values,
            'secrets_set' => $secretsSet,
            'google_redirect_uri' => route('google.callback'),
            'logo_url' => $branding->logoUrl(),
            'logo_custom' => $branding->isCustom(),
        ]);
    }

    public function update(Request $request, SettingsRepository $settings): RedirectResponse
    {
        $flat = SettingsSchema::flat();
        $rules = ['logo' => ['nullable', 'file', 'extensions:png,jpg,jpeg,webp,svg', 'max:2048'], 'remove_logo' => ['nullable', 'boolean']];
        foreach ($flat as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'boolean' => ['nullable', 'boolean'],
                'email' => ['nullable', 'email', 'max:190'],
                'url' => ['nullable', 'url', 'max:255'],
                'number' => ['nullable', 'numeric', 'between:0,100'],
                'textarea' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:255'],
            };
        }
        $data = $request->validate($rules);

        $changed = [];
        foreach ($flat as $key => $field) {
            if (! array_key_exists($key, $data) && $field['type'] !== 'boolean') {
                continue;
            }
            $store = $field['store'] ?? $key;
            $value = $data[$key] ?? null;
            if ($field['type'] === 'boolean') {
                $value = (bool) $value;
            }
            if ($field['secret'] ?? false) {
                if ($value === null || $value === '') {
                    continue; // vide = inchangé
                }
                $settings->set($store, $value, $field['group'], true);
                $changed[] = $key;

                continue;
            }
            if ($settings->get($store) !== $value && ! ($value === null && $settings->get($store) === null)) {
                $settings->set($store, $value, $field['group']);
                $changed[] = $key;
            }
        }

        if ($request->hasFile('logo')) {
            $changed[] = 'logo_path';
            $settings->set('logo_path', $this->storeLogo($request), 'identity');
        } elseif ($request->boolean('remove_logo')) {
            $changed[] = 'logo_path';
            $settings->set('logo_path', '', 'identity');
        }

        if ($changed !== []) {
            activity('settings')->event('settings_updated')->causedBy($request->user())->withProperties(['keys' => $changed])->log('Paramètres modifiés');
        }

        return back()->with('success', 'Paramètres enregistrés.');
    }

    private function storeLogo(Request $request): string
    {
        $file = $request->file('logo');
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'svg') {
            $clean = app(SvgSanitizer::class)->clean((string) file_get_contents($file->getRealPath()));
            if ($clean === null) {
                throw ValidationException::withMessages(['logo' => 'Ce fichier SVG est invalide ou contient du contenu non autorisé.']);
            }
            $path = 'branding/logo-'.now()->timestamp.'.svg';
            Storage::disk('public')->put($path, $clean);

            return $path;
        }
        if (@getimagesize($file->getRealPath()) === false) {
            throw ValidationException::withMessages(['logo' => 'Ce fichier n’est pas une image valide.']);
        }

        return $file->storeAs('branding', 'logo-'.now()->timestamp.'.'.($ext === 'jpeg' ? 'jpg' : $ext), 'public');
    }
}
