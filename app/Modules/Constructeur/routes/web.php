<?php

use App\Modules\Constructeur\Http\Controllers\Admin\FormController as AdminFormController;
use App\Modules\Constructeur\Http\Controllers\Admin\MediaController;
use App\Modules\Constructeur\Http\Controllers\Admin\MenuController;
use App\Modules\Constructeur\Http\Controllers\Admin\PageController as AdminPageController;
use App\Modules\Constructeur\Http\Controllers\Admin\RedirectController as AdminRedirectController;
use App\Modules\Constructeur\Http\Controllers\Admin\TemplateController;
use App\Modules\Constructeur\Http\Controllers\Public\FormController;
use App\Modules\Constructeur\Http\Controllers\Public\PageController;
use App\Modules\Constructeur\Http\Controllers\Public\RedirectController;
use App\Modules\Constructeur\Http\Controllers\Public\SeoController;
use App\Modules\Site\Http\Middleware\ProtectAgainstSpam;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Constructeur (déjà enveloppées par `web` + `module:constructeur`).
*/

Route::get('/p/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('builder.page');
Route::get('/apercu/constructeur/{page}', [PageController::class, 'preview'])->middleware('signed')->name('builder.preview');

// Formulaires personnalisés : limitation de débit + champ piège + délai minimal (réutilise l'anti-spam du module Site).
Route::post('/formulaires/{form}', [FormController::class, 'submit'])
    ->middleware(['throttle:builder-forms', ProtectAgainstSpam::class])->name('builder.form.submit');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('builder.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('builder.robots');

Route::middleware(['auth', 'verified', 'role:super-admin|staff'])->prefix('admin/constructeur')->name('admin.builder.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.builder.pages.index'))->name('index');

    Route::middleware('can:builder.page.view')->group(function () {
        Route::get('/pages', [AdminPageController::class, 'index'])->name('pages.index');
        Route::get('/pages/{page}/editeur', [AdminPageController::class, 'edit'])->name('pages.edit');
    });
    Route::middleware('can:builder.page.manage')->group(function () {
        Route::post('/pages', [AdminPageController::class, 'store'])->name('pages.store');
        Route::post('/pages-du-site/{key}', [AdminPageController::class, 'system'])->where('key', '[a-z0-9._-]+')->name('pages.system');
        Route::post('/pages/{page}/dupliquer', [AdminPageController::class, 'duplicate'])->name('pages.duplicate');
        Route::post('/modeles', [TemplateController::class, 'store'])->name('templates.store');
        Route::delete('/modeles/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');
        Route::put('/pages/{page}', [AdminPageController::class, 'update'])->name('pages.update');
        Route::post('/pages/{page}/versions/{number}/restaurer', [AdminPageController::class, 'restore'])->whereNumber('number')->name('pages.restore');
    });
    Route::middleware('can:builder.page.publish')->group(function () {
        Route::post('/pages/{page}/publier', [AdminPageController::class, 'publish'])->name('pages.publish');
        Route::post('/pages/{page}/depublier', [AdminPageController::class, 'unpublish'])->name('pages.unpublish');
        Route::delete('/pages/{page}', [AdminPageController::class, 'destroy'])->name('pages.destroy');
    });

    Route::middleware('can:builder.form.manage')->prefix('formulaires')->name('forms.')->group(function () {
        Route::get('/', [AdminFormController::class, 'index'])->name('index');
        Route::get('/nouveau', [AdminFormController::class, 'create'])->name('create');
        Route::post('/', [AdminFormController::class, 'store'])->name('store');
        Route::get('/{form}', [AdminFormController::class, 'edit'])->name('edit');
        Route::put('/{form}', [AdminFormController::class, 'update'])->name('update');
        Route::delete('/{form}', [AdminFormController::class, 'destroy'])->name('destroy');
        Route::get('/{form}/reponses', [AdminFormController::class, 'submissions'])->name('submissions');
        Route::get('/{form}/export.csv', [AdminFormController::class, 'export'])->name('export');
        Route::delete('/{form}/reponses/{submission}', [AdminFormController::class, 'destroySubmission'])->whereNumber('submission')->name('submissions.destroy');
    });

    Route::middleware('can:builder.media.manage')->group(function () {
        Route::get('/mediatheque', [MediaController::class, 'index'])->name('media.index');
        Route::get('/mediatheque/liste', [MediaController::class, 'list'])->name('media.list');
        Route::post('/mediatheque', [MediaController::class, 'store'])->name('media.store');
        Route::delete('/mediatheque/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::get('/redirections', [AdminRedirectController::class, 'index'])->name('redirects.index');
        Route::post('/redirections', [AdminRedirectController::class, 'store'])->name('redirects.store');
        Route::delete('/redirections/{redirect}', [AdminRedirectController::class, 'destroy'])->name('redirects.destroy');
    });

    Route::middleware('can:builder.menu.manage')->group(function () {
        Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
        Route::put('/menus/{location}', [MenuController::class, 'update'])->name('menus.update');
    });
});

// Dernier recours avant l'erreur 404 : redirections enregistrées.
Route::fallback(RedirectController::class);
