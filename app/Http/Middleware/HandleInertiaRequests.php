<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\Branding;
use App\Core\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'roles' => $user->getRoleNames()->values(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                    'home' => $user->homeRoute(),
                    'email_verified' => $user->hasVerifiedEmail(),
                ] : null,
            ],
            'locale' => fn () => app()->getLocale(),
            // Traductions ajoutées depuis l'administration (le dictionnaire de base est dans l'interface).
            'translations' => fn () => app()->getLocale() === 'en' ? (object) ($settings->get('translations_en') ?? []) : null,
            'site' => fn () => [
                'name' => $settings->get('site_name'),
                'tagline' => $settings->get('tagline'),
                'motto' => $settings->get('motto'),
                'phone' => $settings->get('phone'),
                'whatsapp' => $settings->get('whatsapp'),
                'email' => $settings->get('email'),
                'address' => $settings->get('address'),
                'cities' => $settings->get('cities'),
                'logo' => app(Branding::class)->logoUrl(),
                'logo_with_name' => (bool) $settings->get('logo_with_name', true),
                'seo' => ['title' => $settings->get('seo_title'), 'description' => $settings->get('seo_description')],
                'socials' => array_filter(collect(['facebook', 'linkedin', 'youtube', 'instagram'])->mapWithKeys(fn (string $k) => [$k => $settings->get($k)])->all()),
            ],
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'modules' => fn () => collect(app(ModuleRegistry::class)->manifests())
                ->mapWithKeys(fn ($m, $slug) => [$slug => app(ModuleRegistry::class)->enabled($slug)]),
            // Pastilles du menu d'administration : éléments en attente (devis, messages, preuves de paiement).
            'navBadges' => fn () => $this->navBadges($request),
            'hiddenRoutes' => fn () => app(ModuleRegistry::class)->hiddenRoutes(),
            // Le module Commerce surcharge cette valeur via le conteneur (clé « cart.count »).
            'cartCount' => fn () => app()->bound('cart.count') ? (int) app('cart.count') : 0,
        ];
    }

    /** @return array<string, int> compte d'éléments à traiter par clé de menu ; vide hors de l'administration. */
    private function navBadges(Request $request): array
    {
        $user = $request->user();
        if ($user === null || ! $request->is('admin', 'admin/*') || ! $user->isStaff()) {
            return [];
        }
        $count = fn (string $table, string $column, string $value): int => Schema::hasTable($table) ? DB::table($table)->where($column, $value)->count() : 0;

        return array_filter([
            'quotes' => $count('quote_requests', 'status', 'new'),
            'messages' => $count('contact_messages', 'status', 'new'),
            'orders' => $count('orders', 'status', 'awaiting_proof'),
        ]);
    }
}
