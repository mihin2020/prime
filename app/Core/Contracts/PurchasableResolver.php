<?php

declare(strict_types=1);

namespace App\Core\Contracts;

/**
 * Registre des types vendables : chaque module enregistre ses types
 * (ex. 'cohort' => Cohort::class) dans son ServiceProvider :
 *   app(PurchasableResolver::class)->register('cohort', Cohort::class);
 * Le module Commerce retrouve un élément par (type, ulid) sans dépendre du module.
 */
class PurchasableResolver
{
    /** @var array<string, class-string<Purchasable&\Illuminate\Database\Eloquent\Model>> */
    private array $types = [];

    public function register(string $type, string $class): void
    {
        $this->types[$type] = $class;
    }

    public function has(string $type): bool
    {
        return isset($this->types[$type]);
    }

    public function find(string $type, string $ulid): ?Purchasable
    {
        $class = $this->types[$type] ?? null;
        if ($class === null) {
            return null;
        }
        $model = $class::query()->where('ulid', $ulid)->first();

        return $model instanceof Purchasable ? $model : null;
    }

    /** @return array<string, class-string> */
    public function types(): array
    {
        return $this->types;
    }
}
