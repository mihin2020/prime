<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\PostStatus;
use App\Modules\Site\Http\Requests\Admin\PostRequest;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Articles de blog (BLG-01). */
class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = PostStatus::tryFrom((string) $request->query('status', ''));

        $posts = Post::query()->with('category:id,name')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%'))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('updated_at')->paginate(15)->withQueryString()
            ->through(fn (Post $p) => [
                'id' => $p->ulid,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category?->name,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'is_public' => $p->isPublic(),
                'published_at' => $p->published_at?->toIso8601String(),
                'is_featured' => $p->is_featured,
            ]);

        return Inertia::render('Admin/Site/Posts/Index', [
            'posts' => $posts,
            'filters' => ['q' => $search, 'status' => $status?->value],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Site/Posts/Form', ['post' => null, ...$this->options()]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = new Post($request->validated());
        $post->author_id = $request->user()->id;
        $post->save();

        return redirect()->route('admin.pages.posts.edit', $post)->with('success', 'Article enregistré.');
    }

    public function edit(Post $post): Response
    {
        return Inertia::render('Admin/Site/Posts/Form', [
            'post' => [
                'id' => $post->ulid,
                'title' => $post->title,
                'slug' => $post->slug,
                'post_category_id' => $post->post_category_id,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
                'tags' => implode(', ', $post->tags ?? []),
                'status' => $post->status->value,
                'published_at' => $post->published_at?->timezone('Africa/Ouagadougou')->format('Y-m-d\TH:i'),
                'is_featured' => $post->is_featured,
                'seo_title' => $post->seo_title,
                'seo_description' => $post->seo_description,
                'cta_label' => $post->cta_label,
                'cta_url' => $post->cta_url,
                'public_url' => route('blog.show', $post->slug),
            ],
            ...$this->options(),
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $post->update($request->validated());

        return back()->with('success', 'Article mis à jour.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('admin.pages.posts.index')->with('success', 'Article placé dans la corbeille.');
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'categories' => PostCategory::query()->orderBy('position')->orderBy('name')->get(['id', 'name'])
                ->map(fn (PostCategory $c) => ['id' => $c->id, 'name' => $c->name]),
            'statuses' => array_map(fn (PostStatus $s) => ['value' => $s->value, 'label' => $s->label()], PostStatus::cases()),
        ];
    }
}
