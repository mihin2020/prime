<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Modules\ModuleRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/** Gestionnaire de modules sans licence (CDC §14, maquette AdminModules). */
class ModuleController
{
    public function __construct(private readonly ModuleRegistry $registry) {}

    public function index(): Response
    {
        $modules = collect($this->registry->manifests())->map(fn (array $m) => [
            'slug' => $m['slug'],
            'name' => $m['name'],
            'description' => $m['description'] ?? '',
            'version' => $m['version'] ?? '1.0.0',
            'requires' => $m['requires'],
            'core' => $m['core'],
            'enabled' => $this->registry->enabled($m['slug']),
        ])->values();

        return Inertia::render('Admin/Modules/Index', ['modules' => $modules]);
    }

    public function enable(string $slug): RedirectResponse
    {
        try {
            $this->registry->enable($slug);
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('prime:sync-permissions');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        activity('modules')->causedBy(auth()->user())->withProperties(['slug' => $slug])->log('module.enabled');

        return back()->with('success', 'Module activé.');
    }

    public function disable(string $slug): RedirectResponse
    {
        try {
            $this->registry->disable($slug);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        activity('modules')->causedBy(auth()->user())->withProperties(['slug' => $slug])->log('module.disabled');

        return back()->with('success', 'Module désactivé. Ses données sont conservées.');
    }
}
