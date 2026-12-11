<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Console;

use App\Modules\Commerce\Enums\InstallmentStatus;
use App\Modules\Commerce\Models\Installment;
use App\Modules\Commerce\Notifications\InstallmentDueNotification;
use Illuminate\Console\Command;

/** Rappels automatiques des échéances (PAY-04) : à J-7 puis chaque semaine tant qu'elles restent dues. */
class RemindInstallmentsCommand extends Command
{
    protected $signature = 'commerce:remind-installments {--days=7 : Fenêtre de rappel avant échéance}';

    protected $description = 'Envoie l’e-mail « échéance à venir » pour les échéances proches ou dépassées';

    public function handle(): int
    {
        $sent = 0;
        Installment::query()->with('order.user')
            ->where('status', InstallmentStatus::Pending)
            ->where('sequence', '>', 1)
            ->whereDate('due_date', '<=', today()->addDays((int) $this->option('days')))
            ->where(fn ($q) => $q->whereNull('reminded_at')->orWhere('reminded_at', '<=', now()->subDays(7)))
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['partially_paid']))
            ->each(function (Installment $installment) use (&$sent): void {
                $installment->order->user->notify(new InstallmentDueNotification($installment));
                $installment->forceFill(['reminded_at' => now()])->save();
                $sent++;
            });

        $this->info("{$sent} rappel(s) d’échéance envoyé(s).");

        return self::SUCCESS;
    }
}
