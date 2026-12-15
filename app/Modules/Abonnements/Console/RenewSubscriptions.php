<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Console;

use App\Modules\Abonnements\Services\SubscriptionService;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'abonnements:renew';

    protected $description = 'Prépare les renouvellements échus (panier et rappel) et expire les abonnements au-delà du délai de grâce.';

    public function handle(SubscriptionService $service): int
    {
        $r = $service->renewDue();
        $this->info("{$r['due']} renouvellement(s) à régler, {$r['expired']} abonnement(s) expiré(s).");

        return self::SUCCESS;
    }
}
