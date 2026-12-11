<?php

use App\Modules\Offres\Http\Controllers\Admin\DiscountRuleController;
use App\Modules\Offres\Http\Controllers\Admin\FormulaController;
use App\Modules\Offres\Http\Controllers\Admin\FormulaItemController;
use App\Modules\Offres\Http\Controllers\Admin\OfferItemController;
use App\Modules\Offres\Http\Controllers\Admin\OffersDashboardController;
use App\Modules\Offres\Http\Controllers\Admin\SectorController;
use App\Modules\Offres\Http\Controllers\Public\OfferController;
use App\Modules\Offres\Http\Controllers\Public\SectorPageController;
use App\Modules\Offres\Http\Controllers\Public\ServiceController;
use Illuminate\Support\Facades\Route;

/*
| Module Secteurs, offres et formules (CDC §5.1 et §16.9).
| Groupe déjà enveloppé par `web` + `module:offres`.
*/

// Site public
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{offerItem:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/offres', [OfferController::class, 'index'])->name('offres.index');
Route::post('/offres/simulateur', [OfferController::class, 'simulate'])->middleware('throttle:60,1')->name('offres.simulate');
Route::get('/secteurs/{sector:slug}', [SectorPageController::class, 'show'])->name('secteurs.show');

// Administration
Route::middleware(['auth', 'verified', 'role:super-admin|staff'])
    ->prefix('admin/offres')->name('admin.offers.')
    ->group(function () {
        Route::middleware('can:offers.offer.view')->group(function () {
            Route::get('/', [OffersDashboardController::class, 'index'])->name('index');
            Route::get('/catalogue', [OffersDashboardController::class, 'catalogue'])->name('catalogue');
            Route::get('/remises', [OffersDashboardController::class, 'discounts'])->name('discounts');
        });

        Route::middleware('can:offers.offer.manage')->group(function () {
            Route::post('/secteurs', [SectorController::class, 'store'])->name('sectors.store');
            Route::put('/secteurs/{sector}', [SectorController::class, 'update'])->name('sectors.update');
            Route::delete('/secteurs/{sector}', [SectorController::class, 'destroy'])->name('sectors.destroy');
            Route::post('/secteurs/{sector}/dupliquer', [SectorController::class, 'duplicate'])->name('sectors.duplicate');
            Route::post('/secteurs/{sector}/deplacer', [SectorController::class, 'move'])->name('sectors.move');

            Route::post('/elements', [OfferItemController::class, 'store'])->name('items.store');
            Route::put('/elements/{offerItem}', [OfferItemController::class, 'update'])->name('items.update');
            Route::delete('/elements/{offerItem}', [OfferItemController::class, 'destroy'])->name('items.destroy');

            Route::post('/formules', [FormulaController::class, 'store'])->name('formulas.store');
            Route::put('/formules/{formula}', [FormulaController::class, 'update'])->name('formulas.update');
            Route::delete('/formules/{formula}', [FormulaController::class, 'destroy'])->name('formulas.destroy');
            Route::post('/formules/{formula}/dupliquer', [FormulaController::class, 'duplicate'])->name('formulas.duplicate');
            Route::post('/formules/{formula}/deplacer', [FormulaController::class, 'move'])->name('formulas.move');

            Route::post('/formules/{formula}/composition', [FormulaItemController::class, 'store'])->name('formulas.items.store');
            Route::put('/formules/{formula}/composition/{formulaItem}', [FormulaItemController::class, 'update'])->name('formulas.items.update');
            Route::delete('/formules/{formula}/composition/{formulaItem}', [FormulaItemController::class, 'destroy'])->name('formulas.items.destroy');
            Route::post('/formules/{formula}/composition/{formulaItem}/deplacer', [FormulaItemController::class, 'move'])->name('formulas.items.move');

            Route::post('/remises', [DiscountRuleController::class, 'store'])->name('discounts.store');
            Route::put('/remises/{discountRule}', [DiscountRuleController::class, 'update'])->name('discounts.update');
            Route::delete('/remises/{discountRule}', [DiscountRuleController::class, 'destroy'])->name('discounts.destroy');
        });
    });
