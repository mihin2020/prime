<?php

declare(strict_types=1);

namespace Tests\Feature\Commerce\Fixtures;

use App\Core\Contracts\PurchasableResolver;
use App\Models\User;
use App\Modules\Commerce\Gateways\SimulatedMobileMoneyGateway;
use App\Modules\Commerce\Models\Payment;
use App\Modules\Commerce\Services\CommerceSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Outils communs aux tests Commerce. */
final class CommerceKit
{
    public const SECRET = 'secret-de-test-webhook';

    public static function boot(): void
    {
        // Table TEMPORAIRE : pas de validation implicite de la transaction de test sous MySQL.
        DB::statement('CREATE TEMPORARY TABLE IF NOT EXISTS commerce_fake_products (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ulid CHAR(26) NOT NULL,
            title VARCHAR(190) NOT NULL,
            price INT UNSIGNED NOT NULL,
            purchasable TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        )');
        app(PurchasableResolver::class)->register(FakeProduct::TYPE, FakeProduct::class);
        config(['prime.payment.webhook_secret' => self::SECRET]);
        Storage::fake('local');

        $settings = app(CommerceSettings::class);
        $settings->set('gateway.simulated_mobile_money.enabled', true);
        $settings->set('gateway.bank_transfer.enabled', true);
    }

    public static function product(int $price = 45000, array $attributes = []): FakeProduct
    {
        return FakeProduct::query()->create(['title' => 'Accueillir et fidéliser le patient au comptoir', 'price' => $price, 'purchasable' => true, ...$attributes]);
    }

    public static function checkoutData(array $overrides = []): array
    {
        return [
            'name' => 'Awa Ouédraogo',
            'organization' => 'Pharmacie du Centre',
            'ifu' => '00012345A',
            'address' => 'Avenue Kwame Nkrumah',
            'city' => 'Ouagadougou',
            'country' => 'BF',
            'payment_method' => 'orange_money',
            'phone' => '+226 07 12 34 56',
            'payment_plan' => 'full',
            'terms' => '1',
            ...$overrides,
        ];
    }

    /** @return array{0: string, 1: string} [corps, signature] d'une notification du simulateur */
    public static function webhook(Payment $payment, array $overrides = [], ?string $secret = null): array
    {
        $body = json_encode([
            'event_id' => 'evt_'.Str::ulid(),
            'type' => 'payment.succeeded',
            'reference' => $payment->reference,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'operator' => $payment->method,
            'transaction_id' => 'SIM-TEST',
            'timestamp' => time(),
            ...$overrides,
        ], JSON_THROW_ON_ERROR);

        return [$body, 'sha256='.hash_hmac('sha256', $body, $secret ?? self::SECRET)];
    }

    public static function webhookServer(string $signature): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_'.strtoupper(str_replace('-', '_', SimulatedMobileMoneyGateway::SIGNATURE_HEADER)) => $signature];
    }

    public static function buyer(): User
    {
        return userWithRole('student');
    }
}
