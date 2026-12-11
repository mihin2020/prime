<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Gateways;

/** Registre des pilotes de paiement activables (PAY-01). */
class GatewayRegistry
{
    /** @var array<string, class-string<AbstractGateway>> */
    private array $drivers = [];

    public function register(string $key, string $class): void
    {
        $this->drivers[$key] = $class;
    }

    public function find(string $key): ?AbstractGateway
    {
        return isset($this->drivers[$key]) ? app($this->drivers[$key]) : null;
    }

    /** @return array<string, AbstractGateway> */
    public function all(): array
    {
        return collect($this->drivers)->map(fn ($class) => app($class))->all();
    }

    /** @return array<string, AbstractGateway> */
    public function enabled(): array
    {
        return array_filter($this->all(), fn (AbstractGateway $g) => $g->isEnabled());
    }

    /**
     * Moyens proposés à la caisse, tous pilotes actifs confondus.
     *
     * @return array<int, array{key: string, label: string, hint: string, badge: string, needs_phone: bool, driver: string}>
     */
    public function checkoutMethods(): array
    {
        $methods = [];
        foreach ($this->enabled() as $key => $gateway) {
            foreach ($gateway->methods() as $method) {
                $methods[] = [...$method, 'driver' => $key];
            }
        }

        return $methods;
    }

    public function gatewayForMethod(string $method): ?AbstractGateway
    {
        foreach ($this->enabled() as $gateway) {
            foreach ($gateway->methods() as $m) {
                if ($m['key'] === $method) {
                    return $gateway;
                }
            }
        }

        return null;
    }
}
