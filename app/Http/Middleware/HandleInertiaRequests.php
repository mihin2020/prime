<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $settings = app(SettingsRepository::class);
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'ulid' => $user->ulid,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'roles' => $user->getRoleNames()->values(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                    'home' => $user->homeRoute(),
                    'email_verified' => $user->hasVerifiedEmail(),
                ] : null,
            ],
            'site' => fn () => [
                'name' => $settings->get('site_name'),
                'tagline' => $settings->get('tagline'),
                'motto' => $settings->get('motto'),
                'phone' => $settings->get('phone'),
                'whatsapp' => $settings->get('whatsapp'),
                'email' => $settings->get('email'),
                'address' => $settings->get('address'),
                'cities' => $settings->get('cities'),
            ],
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'modules' => fn () => collect(app(ModuleRegistry::class)->manifests())
                ->mapWithKeys(fn ($m, $slug) => [$slug => app(ModuleRegistry::class)->enabled($slug)]),
            // Le module Commerce surcharge cette valeur via le conteneur (clé « cart.count »).
            'cartCount' => fn () => app()->bound('cart.count') ? (int) app('cart.count') : 0,
        ];
    }
}
