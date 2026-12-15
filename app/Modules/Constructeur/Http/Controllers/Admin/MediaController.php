<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Media;
use App\Modules\Constructeur\Models\Menu;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Support\SvgSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Médiathèque (CMS-02) : types vérifiés sur le contenu réel, nom aléatoire, 5 Mo maximum. */
class MediaController extends Controller
{
    private const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'image/svg+xml' => 'svg', 'application/pdf' => 'pdf',
    ];

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $items = Media::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('original_name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%')->orWhere('alt', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%')))
            ->latest()->paginate(24)->withQueryString()->through(fn (Media $m) => $this->present($m));

        return Inertia::render('Admin/Constructeur/Media/Index', ['media' => $items, 'filters' => ['q' => $q]]);
    }

    /** Liste JSON pour le sélecteur de médias de l'éditeur. */
    public function list(): JsonResponse
    {
        return response()->json(Media::query()->where('mime', 'like', 'image/%')->latest()->limit(100)->get()->map(fn (Media $m) => $this->present($m)));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'alt' => ['nullable', 'string', 'max:190'],
        ], ['file.max' => 'Le fichier dépasse 5 Mo.'], ['file' => 'fichier', 'alt' => 'texte alternatif']);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        [$mime, $ext, $content] = $this->inspect($file);

        // Depuis l'éditeur, le nom du fichier sert de description provisoire : elle se modifie dans le bloc.
        if ($request->wantsJson() && ! $request->filled('alt')) {
            $request->merge(['alt' => Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))->replace(['-', '_'], ' ')->limit(180, '')->toString()]);
        }
        if (str_starts_with($mime, 'image/') && trim((string) $request->input('alt')) === '') {
            throw ValidationException::withMessages(['alt' => 'Le texte alternatif est obligatoire pour une image.']);
        }

        $ulid = (string) Str::ulid();
        $path = 'builder/'.now()->format('Y').'/'.$ulid.'.'.$ext;
        Storage::disk('public')->put($path, $content);

        $media = Media::query()->create([
            'ulid' => $ulid, 'path' => $path, 'mime' => $mime, 'size' => strlen($content),
            'original_name' => Str::limit(preg_replace('/[^\p{L}\p{N}._ -]/u', '', $file->getClientOriginalName()) ?: 'fichier', 180, ''),
            'alt' => $request->filled('alt') ? trim(strip_tags((string) $request->input('alt'))) : null,
            'user_id' => $request->user()->id,
        ]);

        return $request->wantsJson() ? response()->json($this->present($media), 201) : back()->with('success', 'Fichier téléversé.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        if ($this->isUsed($media)) {
            return back()->with('error', 'Ce fichier est utilisé dans une page ou un menu : retirez-le d’abord.');
        }
        Storage::disk('public')->delete($media->path);
        $media->delete();

        return back()->with('success', 'Fichier supprimé.');
    }

    /**
     * Type réel (contenu) : l'extension et le type déclarés par le client sont ignorés.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function inspect(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

        $looksSvg = in_array($mime, ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'], true) && stripos($content, '<svg') !== false;
        if ($looksSvg) {
            $clean = SvgSanitizer::clean($content);
            if ($clean === null) {
                throw ValidationException::withMessages(['file' => 'Ce fichier SVG est invalide ou dangereux.']);
            }

            return ['image/svg+xml', 'svg', $clean];
        }
        if (! isset(self::TYPES[$mime])) {
            throw ValidationException::withMessages(['file' => 'Type de fichier non autorisé (JPG, PNG, WebP, SVG ou PDF uniquement).']);
        }

        return [$mime, self::TYPES[$mime], $content];
    }

    private function isUsed(Media $media): bool
    {
        $url = $media->url();
        $needles = array_unique([$url, str_replace('/', '\/', $url), '/storage/'.$media->path]);
        foreach ($needles as $needle) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $needle).'%';
            if (Page::query()->where(fn ($q) => $q->where('blocks', 'like', $like)->orWhere('draft_blocks', 'like', $like)->orWhere('seo_image', 'like', $like))->exists()
                || Menu::query()->where('items', 'like', $like)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function present(Media $m): array
    {
        return ['id' => $m->ulid, 'url' => $m->url(), 'name' => $m->original_name, 'mime' => $m->mime, 'size' => $m->size, 'alt' => $m->alt, 'is_image' => $m->isImage(), 'created_at' => $m->created_at?->toIso8601String()];
    }
}
