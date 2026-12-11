<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Core\Permissions\PermissionCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prime:sync-permissions')]
#[Description('Enregistre les rôles de référence et les permissions déclarées par le socle et les modules')]
class SyncPermissions extends Command
{
    public function handle(PermissionCatalog $catalog): int
    {
        $count = $catalog->sync();
        $this->info("{$count} permissions synchronisées.");

        return self::SUCCESS;
    }
}
