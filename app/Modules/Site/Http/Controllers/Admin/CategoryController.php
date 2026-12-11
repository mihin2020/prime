<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\Admin\CategoryRequest;
use App\Modules\Site\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Catégories du blog. */
class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Site/Categories/Index', [
            'categories' => PostCategory::query()->withCount('posts')->orderBy('position')->orderBy('name')->get()
                ->map(fn (PostCategory $c) => ['id' => $c->ulid, 'name' => $c->name, 'slug' => $c->slug, 'position' => $c->position, 'posts_count' => $c->posts_count]),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        PostCategory::query()->create([...$data, 'position' => $data['position'] ?? 0]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function update(CategoryRequest $request, PostCategory $category): RedirectResponse
    {
        $data = $request->validated();
        $category->update([...$data, 'position' => $data['position'] ?? 0]);

        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(PostCategory $category): RedirectResponse
    {
        // Les articles de la catégorie restent publiés, sans catégorie (clé étrangère nullOnDelete).
        $category->delete();

        return back()->with('success', 'Catégorie supprimée.');
    }
}
