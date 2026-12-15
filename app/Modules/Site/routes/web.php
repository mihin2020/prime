<?php

use App\Modules\Site\Http\Controllers\Admin\CategoryController;
use App\Modules\Site\Http\Controllers\Admin\ContactMessageController;
use App\Modules\Site\Http\Controllers\Admin\ContentController;
use App\Modules\Site\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Modules\Site\Http\Controllers\Admin\KeyFigureController;
use App\Modules\Site\Http\Controllers\Admin\PageController as AdminPageController;
use App\Modules\Site\Http\Controllers\Admin\PostController;
use App\Modules\Site\Http\Controllers\Admin\QuoteRequestController;
use App\Modules\Site\Http\Controllers\Admin\TestimonialController;
use App\Modules\Site\Http\Controllers\BlogController;
use App\Modules\Site\Http\Controllers\ContactController;
use App\Modules\Site\Http\Controllers\FaqController;
use App\Modules\Site\Http\Controllers\HomeController;
use App\Modules\Site\Http\Controllers\NewsletterController;
use App\Modules\Site\Http\Controllers\PageController;
use App\Modules\Site\Http\Controllers\QuoteController;
use App\Modules\Site\Http\Middleware\ProtectAgainstSpam;
use App\Modules\Site\Models\Page;
use Illuminate\Support\Facades\Route;

/*
| Routes du module Site (déjà enveloppées par `web` + `module:site`).
| La route `home` est déclarée par SiteServiceProvider, hors du middleware
| `module:site`, pour que l'accueil réponde toujours.
*/

// Formulaires publics : limitation de débit + champ piège + délai minimal (FORM-05).
$antispam = ['throttle:site-forms', ProtectAgainstSpam::class];

Route::get('/apercu/accueil/{variant}', [HomeController::class, 'preview'])
    ->middleware(['auth', 'role:super-admin|staff'])->name('site.home.preview');

Route::get('/a-propos', [PageController::class, 'about'])->name('pages.about');
foreach (Page::LEGAL as $slug => $name) {
    Route::get('/'.$slug, [PageController::class, 'legal'])->defaults('slug', $slug)->name($name);
}

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware($antispam)->name('contact.store');

Route::get('/devis', [QuoteController::class, 'create'])->name('devis');
Route::post('/devis', [QuoteController::class, 'store'])->middleware($antispam)->name('devis.store');
Route::get('/devis/confirmation', [QuoteController::class, 'confirmation'])->name('devis.confirmation');

Route::get('/faq', [FaqController::class, 'index'])->name('faq');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])
    ->middleware(['throttle:site-forms', ProtectAgainstSpam::class.':newsletter'])->name('newsletter.subscribe');
Route::get('/newsletter/confirmer/{subscriber}', [NewsletterController::class, 'confirm'])
    ->middleware('signed')->name('newsletter.confirm');

// Administration des contenus (CDC §13, HOME-02).
Route::middleware(['auth', 'verified', 'role:super-admin|staff', 'can:cms.page.view'])
    ->prefix('admin/contenus')->name('admin.pages.')->group(function () {
        Route::get('/', [ContentController::class, 'index'])->name('index');
        Route::get('/articles', [PostController::class, 'index'])->name('posts.index');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/faq', [AdminFaqController::class, 'index'])->name('faqs.index');
        Route::get('/temoignages', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::get('/chiffres-cles', [KeyFigureController::class, 'index'])->name('figures.index');
        Route::get('/pages', [AdminPageController::class, 'index'])->name('legal.index');
        Route::get('/messages', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
        Route::get('/demandes-de-devis', [QuoteRequestController::class, 'index'])->name('quotes.index');
        Route::get('/demandes-de-devis/{quote}', [QuoteRequestController::class, 'show'])->name('quotes.show');

        Route::middleware('can:cms.page.manage')->group(function () {
            Route::put('/accueil', [ContentController::class, 'updateHome'])->name('home.update');

            Route::get('/articles/nouveau', [PostController::class, 'create'])->name('posts.create');
            Route::post('/articles', [PostController::class, 'store'])->name('posts.store');
            Route::get('/articles/{post}/modifier', [PostController::class, 'edit'])->name('posts.edit');
            Route::put('/articles/{post}', [PostController::class, 'update'])->name('posts.update');
            Route::delete('/articles/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::post('/faq', [AdminFaqController::class, 'store'])->name('faqs.store');
            Route::put('/faq/{faq}', [AdminFaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faq/{faq}', [AdminFaqController::class, 'destroy'])->name('faqs.destroy');

            Route::post('/temoignages', [TestimonialController::class, 'store'])->name('testimonials.store');
            Route::put('/temoignages/{testimonial}', [TestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/temoignages/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');

            Route::post('/chiffres-cles', [KeyFigureController::class, 'store'])->name('figures.store');
            Route::put('/chiffres-cles/{figure}', [KeyFigureController::class, 'update'])->name('figures.update');
            Route::delete('/chiffres-cles/{figure}', [KeyFigureController::class, 'destroy'])->name('figures.destroy');

            Route::get('/pages/nouvelle', [AdminPageController::class, 'create'])->name('legal.create');
            Route::post('/pages', [AdminPageController::class, 'store'])->name('legal.store');
            Route::get('/pages/{page}/modifier', [AdminPageController::class, 'edit'])->name('legal.edit');
            Route::put('/pages/{page}', [AdminPageController::class, 'update'])->name('legal.update');
            Route::delete('/pages/{page}', [AdminPageController::class, 'destroy'])->name('legal.destroy');

            Route::put('/messages/{message}', [ContactMessageController::class, 'update'])->name('messages.update');
            Route::put('/demandes-de-devis/{quote}', [QuoteRequestController::class, 'update'])->name('quotes.update');
        });
    });
