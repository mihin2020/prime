<?php

use App\Modules\Crm\Http\Controllers\Admin\QuoteController;
use App\Modules\Crm\Http\Controllers\Pub\ClientQuoteController;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Devis (déjà enveloppées par `web` + `module:crm`).
*/

// ---- Page publique de consultation d'un devis (jeton aléatoire de 48 caractères) -------------
Route::prefix('devis/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->middleware('throttle:30,1')->group(function () {
    Route::get('/', [ClientQuoteController::class, 'show'])->name('devis.client');
    Route::get('/pdf', [ClientQuoteController::class, 'pdf'])->name('devis.client.pdf');
    Route::post('/accepter', [ClientQuoteController::class, 'accept'])->name('devis.client.accept');
    Route::post('/refuser', [ClientQuoteController::class, 'refuse'])->name('devis.client.refuse');
});

Route::middleware(['auth', 'verified', 'role:super-admin|staff'])->prefix('admin/devis')->name('admin.crm.quotes.')->group(function () {
    Route::middleware('can:crm.lead.view')->group(function () {
        Route::get('/', [QuoteController::class, 'index'])->name('index');
        Route::get('/{quote}', [QuoteController::class, 'show'])->where('quote', '[0-9A-Za-z]{26}')->name('show');
        Route::get('/{quote}/pdf', [QuoteController::class, 'pdf'])->name('pdf');
    });

    Route::middleware('can:crm.quote.manage')->group(function () {
        // Depuis une demande reçue sur le site : crée le dossier client si besoin, puis ouvre le devis à chiffrer.
        Route::get('/demandes/{request}/preparer', [QuoteController::class, 'prepare'])->name('prepare');
        Route::get('/dossiers/{opportunity}/nouveau', [QuoteController::class, 'create'])->name('create');
        Route::post('/dossiers/{opportunity}', [QuoteController::class, 'store'])->name('store');
        Route::get('/{quote}/modifier', [QuoteController::class, 'edit'])->name('edit');
        Route::put('/{quote}', [QuoteController::class, 'update'])->name('update');
        Route::post('/{quote}/envoyer', [QuoteController::class, 'send'])->name('send');
    });
});
