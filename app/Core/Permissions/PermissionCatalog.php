<?php

declare(strict_types=1);

namespace App\Core\Permissions;

use App\Core\Modules\ModuleRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rassemble les permissions déclarées par le socle et par chaque module,
 * et les enregistre en base avec les rôles de référence (CDC §4).
 */
class PermissionCatalog
{
    public const ROLES = [
        'super-admin' => 'Super-administrateur',
        'staff' => 'Personnel',
        'instructor' => 'Formateur',
        'organization' => 'Organisation',
        'student' => 'Apprenant',
        'mystery-visitor' => 'Visiteur mystère',
    ];

    public function __construct(private readonly ModuleRegistry $modules) {}

    /**
     * @return array<string, array<string, string>> permissions groupées par module
     */
    public function grouped(): array
    {
        $groups = ['core' => require app_path('Core/permissions.php')];
        foreach ($this->modules->manifests() as $slug => $manifest) {
            $file = $manifest['path'].DIRECTORY_SEPARATOR.'permissions.php';
            if (is_file($file)) {
                $groups[$slug] = require $file;
            }
        }

        return $groups;
    }

    public function sync(): int
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $count = 0;
        foreach ($this->grouped() as $permissions) {
            foreach (array_keys($permissions) as $name) {
                Permission::findOrCreate($name, 'web');
                $count++;
            }
        }
        foreach (array_keys(self::ROLES) as $role) {
            Role::findOrCreate($role, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $count;
    }
}
