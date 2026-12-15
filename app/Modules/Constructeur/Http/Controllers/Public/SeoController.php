<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** sitemap.xml et robots.txt dynamiques. */
class SeoController extends Controller
{
    /** Routes publiques connues (ajoutées seulement si elles existent). */
    private const ROUTES = ['home', 'pages.about', 'programmes.index', 'offres.index', 'agenda', 'blog.index', 'faq', 'contact', 'devis'];

    public function sitemap(): Response
    {
        $urls = [];
        foreach (self::ROUTES as $name) {
            if (Route::has($name)) {
                $urls[] = ['loc' => route($name), 'lastmod' => null];
            }
        }
        foreach (Page::query()->free()->public()->orderBy('slug')->get(['slug', 'updated_at']) as $p) {
            $urls[] = ['loc' => route('builder.page', $p->slug), 'lastmod' => $p->updated_at?->toDateString()];
        }
        if (Route::has('blog.show') && Schema::hasTable('site_posts')) {
            foreach (DB::table('site_posts')->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->get(['slug', 'updated_at']) as $post) {
                $urls[] = ['loc' => route('blog.show', $post->slug), 'lastmod' => $post->updated_at ? substr((string) $post->updated_at, 0, 10) : null];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /apercu\nDisallow: /mon-espace\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
