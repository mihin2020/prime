<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers\Admin;

use App\Core\Contracts\PurchasableResolver;
use App\Http\Controllers\Controller;
use App\Modules\Commerce\Http\Requests\CouponRequest;
use App\Modules\Commerce\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Coupons (maquette AdminCoupons, CPN-01 à 03 et CPN-06). */
class CouponController extends Controller
{
    public function index(Request $request, PurchasableResolver $resolver): Response
    {
        $archived = $request->query('vue') === 'archives';
        $coupons = Coupon::query()
            ->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->withCount('countedRedemptions as uses')
            ->latest('id')->get()
            ->map(fn (Coupon $c) => [
                'ulid' => $c->ulid,
                'code' => $c->code,
                'description' => $c->description,
                'scope' => $c->scope->value,
                'scope_types' => $c->scope_types ?? [],
                'discount_type' => $c->discount_type->value,
                'value' => $c->value,
                'value_label' => $c->valueLabel(),
                'max_uses_per_user' => $c->max_uses_per_user,
                'max_uses_total' => $c->max_uses_total,
                'min_order_amount' => $c->min_order_amount,
                'starts_at' => $c->starts_at?->toDateString(),
                'expires_at' => $c->expires_at?->toDateString(),
                'expired' => $c->isExpired(),
                'is_active' => $c->is_active,
                'archived' => $c->archived_at !== null,
                'uses' => (int) $c->uses,
            ]);

        return Inertia::render('Admin/Commerce/Coupons', [
            'coupons' => $coupons,
            'archived' => $archived,
            'types' => array_keys($resolver->types()),
            'suggestedCode' => Str::upper(Str::random(8)),
            'canManage' => $request->user()->can('commerce.coupon.manage'),
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($request->payload());
        activity('commerce')->performedOn($coupon)->causedBy($request->user())->log('Coupon créé');

        return back()->with('success', 'Coupon '.$coupon->code.' créé.');
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        abort_if($coupon->archived_at !== null, 404);
        $coupon->update($request->payload());
        activity('commerce')->performedOn($coupon)->causedBy($request->user())->log('Coupon modifié');

        return back()->with('success', 'Coupon '.$coupon->code.' mis à jour.');
    }

    /** Suppression définitive, sauf si le coupon a servi : il est alors archivé (CPN-06). */
    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        if ($coupon->redemptions()->exists()) {
            $coupon->forceFill(['archived_at' => now(), 'is_active' => false])->save();
            activity('commerce')->performedOn($coupon)->causedBy($request->user())->log('Coupon archivé');

            return back()->with('success', 'Coupon '.$coupon->code.' archivé : il a déjà été utilisé, son historique est conservé.');
        }
        $code = $coupon->code;
        $coupon->delete();
        activity('commerce')->causedBy($request->user())->withProperties(['code' => $code])->log('Coupon supprimé');

        return back()->with('success', 'Coupon '.$code.' supprimé.');
    }
}
