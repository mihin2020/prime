<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Database\Seeders;

use App\Modules\Commerce\Enums\CouponScope;
use App\Modules\Commerce\Enums\CouponType;
use App\Modules\Commerce\Models\Coupon;
use App\Modules\Commerce\Services\CommerceSettings;
use Illuminate\Database\Seeder;

/**
 * Démonstration (local uniquement) : moyens de paiement et deux coupons.
 * Aucune commande de démonstration : elles dépendent des types vendables des autres modules.
 */
class CommerceDemoSeeder extends Seeder
{
    public function run(CommerceSettings $settings): void
    {
        $settings->set('gateway.simulated_mobile_money.enabled', true);
        $settings->set('gateway.simulated_mobile_money.mode', 'test');
        $settings->set('gateway.bank_transfer.enabled', true);
        $settings->set('gateway.bank_transfer.mode', 'live');
        $settings->set('gateway.bank_transfer.beneficiary', 'PRIME RISE ACADEMY');
        $settings->set('gateway.bank_transfer.bank_name', 'Banque à compléter (coordonnées fictives)');
        $settings->set('gateway.bank_transfer.iban', 'BF00 0000 0000 0000 0000 0000 000 (à compléter)');
        $settings->set('gateway.bank_transfer.bic', 'à compléter');
        $settings->set('gateway.manual_cash.enabled', true);
        $settings->set('tax_rate', 0);

        Coupon::query()->updateOrCreate(['code' => 'BIENVENUE10'], [
            'description' => 'Bienvenue : 10 % sur votre première formation',
            'scope' => CouponScope::Global,
            'discount_type' => CouponType::Percent,
            'value' => 10,
            'max_uses_per_user' => 1,
            'max_uses_total' => 200,
            'min_order_amount' => 30000,
            'expires_at' => now()->addMonths(3)->endOfDay(),
            'is_active' => true,
        ]);
        Coupon::query()->updateOrCreate(['code' => 'GROUPE3'], [
            'description' => 'Inscription de groupe : 15 000 FCFA de remise dès 3 places',
            'scope' => CouponScope::Global,
            'discount_type' => CouponType::Fixed,
            'value' => 15000,
            'max_uses_per_user' => 3,
            'min_order_amount' => 100000,
            'expires_at' => now()->addMonths(6)->endOfDay(),
            'is_active' => true,
        ]);
    }
}
