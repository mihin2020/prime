<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\PostCategory;
use App\Modules\Site\Support\HtmlOutline;
use App\Modules\Site\Support\SiteContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Blog public (BLG-02) : liste filtrable et article avec sommaire, partage et articles liés. */
class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $categorySlug = (string) $request->query('categorie', '');
        $category = $categorySlug !== '' ? PostCategory::query()->where('slug', $categorySlug)->first() : null;

        $featured = null;
        if ($search === '' && ! $category && (int) $request->query('page', 1) === 1) {
            $featured = Post::query()->published()->with('category:id,name,slug')
                ->where('is_featured', true)->latest('published_at')->first();
        }

        $posts = Post::query()->published()->with('category:id,name,slug')
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->when($category, fn ($q) => $q->where('post_category_id', $category->id))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('body', 'like', $like));
            })
            ->latest('published_at')
            ->paginate(9)->withQueryString()
            ->through(fn (Post $p) => SiteContent::postCard($p));

        $categories = PostCategory::query()->orderBy('position')->orderBy('name')
            ->withCount(['posts' => fn ($q) => $q->published()])->get()
            ->filter(fn (PostCategory $c) => $c->posts_count > 0)
            ->map(fn (PostCategory $c) => ['name' => $c->name, 'slug' => $c->slug, 'count' => $c->posts_count])->values();

        return Inertia::render('Public/Blog/Index', [
            'featured' => $featured ? SiteContent::postCard($featured) : null,
            'posts' => $posts,
            'categories' => $categories,
            'filters' => ['q' => $search, 'categorie' => $category?->slug],
        ]);
    }

    public function show(Request $request, Post $post, SiteContent $content): Response
    {
        // Un brouillon n'est visible que du personnel autorisé (aperçu).
        if (! $post->isPublic() && ! $request->user()?->can('cms.page.view')) {
            abort(404);
        }

        $post->load(['category:id,name,slug', 'author:id,name']);
        $outline = HtmlOutline::build($post->body);

        return Inertia::render('Public/Blog/Show', [
            'post' => [
                ...SiteContent::postCard($post),
                'html' => $outline['html'],
                'toc' => $outline['toc'],
                'tags' => $post->tags ?? [],
                'author' => $post->author?->name ?? 'PRIME RISE ACADEMY',
                'seo_title' => $post->seo_title,
                'seo_description' => $post->seo_description ?: $post->excerpt,
                'cta_label' => $post->cta_label,
                'cta_url' => $post->cta_url,
                'is_draft' => ! $post->isPublic(),
            ],
            'related' => $content->recentPosts(3, $post->id, $post->post_category_id) ?: $content->recentPosts(3, $post->id),
            'url' => route('blog.show', $post->slug),
        ]);
    }
}
