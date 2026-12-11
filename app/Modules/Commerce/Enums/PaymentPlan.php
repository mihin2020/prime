<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Enums;

use Carbon\CarbonImmutable;

/** Échéanciers (PAY-04) : comptant, 50 % / 50 %, 3 fois. Valeurs alignées sur les modules Offres et Programmes. */
enum PaymentPlan: string
{
    case Full = 'full';
    case Half = 'half';
    case Three = 'three';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Comptant',
            self::Half => '50 % / 50 %',
            self::Three => 'En 3 fois',
        };
    }

    public function parts(): int
    {
        return match ($this) {
            self::Full => 1,
            self::Half => 2,
            self::Three => 3,
        };
    }

    /**
     * Découpe un total en échéances entières (le reste va à la première) et les date.
     *
     * @return array<int, array{sequence: int, label: string, amount: int, due_date: string}>
     */
    public function schedule(int $total, CarbonImmutable $start, int $balanceDays = 60, int $stepDays = 30): array
    {
        $parts = $this->parts();
        $base = intdiv($total, $parts);
        $rest = $total - $base * $parts;
        $rows = [];
        for ($i = 1; $i <= $parts; $i++) {
            $due = match ($this) {
                self::Full => $start,
                self::Half => $i === 1 ? $start : $start->addDays($balanceDays),
                self::Three => $start->addDays(($i - 1) * $stepDays),
            };
            $rows[] = [
                'sequence' => $i,
                'label' => match ($this) {
                    self::Full => 'Paiement comptant',
                    self::Half => $i === 1 ? 'Acompte 50 %' : 'Solde 50 %',
                    self::Three => "Échéance {$i}/3",
                },
                'amount' => $base + ($i === 1 ? $rest : 0),
                'due_date' => $due->toDateString(),
            ];
        }

        return $rows;
    }
}
