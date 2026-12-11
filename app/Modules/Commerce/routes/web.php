<?php

use App\Modules\Commerce\Http\Controllers\AccountOrderController;
use App\Modules\Commerce\Http\Controllers\Admin\CouponController;
use App\Modules\Commerce\Http\Controllers\Admin\OrderController;
use App\Modules\Commerce\Http\Controllers\Admin\PaymentMethodController;
use App\Modules\Commerce\Http\Controllers\Admin\RefundController;
use App\Modules\Commerce\Http\Controllers\CartController;
use App\Modules\Commerce\Http\Controllers\CheckoutController;
use App\Modules\Commerce\Http\Controllers\InvoiceController;
use App\Modules\Commerce\Http\Controllers\PaymentController;
use App\Modules\Commerce\Http\Controllers\SimulatorController;
use App\Modules\Commerce\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Commerce (déjà enveloppées par `web` + `module:commerce`).
*/

// Panier : visiteurs et utilisateurs connectés (ECO-01).
Route::get('/panier', [CartController::class, 'index'])->name('cart.index');
Route::post('/panier', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.add');
Route::post('/panier/coupon', [CartController::class, 'coupon'])->middleware('throttle:20,1')->name('cart.coupon');
Route::patch('/panier/{type}/{ulid}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/panier/{type}/{ulid}', [CartController::class, 'destroy'])->name('cart.remove');

// Notifications serveur à serveur des prestataires : signature HMAC, pas de CSRF (exclusion du socle « webhooks/* »).
Route::post('/webhooks/paiement/{driver}', WebhookController::class)->middleware('throttle:120,1')->name('payments.webhook');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/caisse', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/caisse', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

    Route::get('/paiement/simulateur/{payment}', [SimulatorController::class, 'show'])->name('payments.simulator');
    Route::post('/paiement/simulateur/{payment}', [SimulatorController::class, 'decide'])->middleware('throttle:10,1')->name('payments.simulator.decide');
    Route::get('/paiement/{payment}/retour', [PaymentController::class, 'show'])->name('payments.return');
    Route::post('/paiement/{payment}/preuve', [PaymentController::class, 'proof'])->middleware('throttle:10,1')->name('payments.proof');

    Route::get('/apprenant/achats', [AccountOrderController::class, 'index'])->name('apprenant.orders');
    Route::post('/apprenant/achats/echeances/{installment}/payer', [AccountOrderController::class, 'pay'])->middleware('throttle:10,1')->name('apprenant.installments.pay');
    Route::get('/factures/{invoice}', [InvoiceController::class, 'download'])->name('invoices.download');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:super-admin|staff'])->group(function () {
    Route::middleware('can:commerce.order.view')->group(function () {
        Route::get('/commandes', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/commandes/export', [OrderController::class, 'export'])->name('orders.export');
        Route::get('/commandes/paiements/{payment}/preuve', [OrderController::class, 'proof'])->name('payments.proof');
        Route::get('/commandes/factures/{invoice}', [OrderController::class, 'invoice'])->name('invoices.download');
    });

    Route::middleware('can:commerce.order.manage')->group(function () {
        Route::post('/commandes/paiements/{payment}/valider', [OrderController::class, 'approve'])->name('payments.approve');
        Route::post('/commandes/paiements/{payment}/refuser', [OrderController::class, 'reject'])->name('payments.reject');
        Route::post('/commandes/{order}/especes', [OrderController::class, 'cash'])->name('orders.cash');
        Route::post('/commandes/{order}/annuler', [OrderController::class, 'cancel'])->name('orders.cancel');
    });

    // Remboursement : nouvelle saisie du mot de passe exigée (ECO-06).
    Route::middleware(['can:commerce.refund.create', 'password.confirm'])->group(function () {
        Route::get('/commandes/{order}/remboursement', [RefundController::class, 'create'])->name('orders.refund.create');
        Route::post('/commandes/{order}/remboursement', [RefundController::class, 'store'])->name('orders.refund.store');
    });

    Route::put('/commandes/moyens-de-paiement/{driver}', [PaymentMethodController::class, 'update'])
        ->middleware('can:commerce.gateway.manage')->name('payment-methods.update');

    Route::get('/coupons', [CouponController::class, 'index'])->middleware('can:commerce.coupon.view')->name('coupons.index');
    Route::middleware('can:commerce.coupon.manage')->group(function () {
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });
});
