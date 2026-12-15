<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use App\Models\User;
use App\Modules\Constructeur\Enums\PageStatus;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Models\PageVersion;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Enregistrements, versions et publication des pages (historique : 50 versions par page). */
class PageManager
{
    public const KEEP_VERSIONS = 50;

    /**
     * Nettoie les blocs reçus pour un utilisateur donné.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sanitize(Page $page, mixed $blocks, User $user): array
    {
        $existing = $this->htmlIds($page->workingBlocks()) + $this->htmlIds($page->blocks);

        return (new BlockSanitizer($user->hasRole('super-admin'), array_values($existing)))->clean($blocks);
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, string>
     */
    private function htmlIds(array $blocks): array
    {
        $ids = [];
        foreach ($blocks as $b) {
            if (($b['type'] ?? '') === 'html' && isset($b['id'])) {
                $ids[$b['id']] = $b['id'];
            }
        }

        return $ids;
    }

    /** Enregistrement automatique : met à jour la copie de travail uniquement. */
    public function autosave(Page $page, array $blocks, User $user): void
    {
        $page->forceFill(['draft_blocks' => $blocks, 'updated_by' => $user->id])->save();
    }

    /** Enregistrement manuel : copie de travail + métadonnées + nouvelle version. */
    public function save(Page $page, array $meta, array $blocks, User $user, string $note = 'Enregistrement'): void
    {
        DB::transaction(function () use ($page, $meta, $blocks, $user, $note) {
            $page->fill($meta)->forceFill(['draft_blocks' => $blocks, 'updated_by' => $user->id])->save();
            $this->snapshot($page, $blocks, $user, $note);
        });
        $this->logHtml($page, $blocks, $user);
    }

    public function publish(Page $page, User $user, ?CarbonInterface $at = null): void
    {
        DB::transaction(function () use ($page, $user, $at) {
            $blocks = $page->workingBlocks();
            $future = $at !== null && $at->isFuture();
            $page->forceFill([
                'blocks' => $blocks,
                'draft_blocks' => null,
                'status' => $future ? PageStatus::Scheduled : PageStatus::Published,
                'publish_at' => $future ? $at : null,
                'published_at' => $future ? null : ($page->published_at ?? now()),
                'updated_by' => $user->id,
            ])->save();
            $this->snapshot($page, $blocks, $user, $future ? 'Publication programmée' : 'Publication');
        });
    }

    public function unpublish(Page $page, User $user): void
    {
        $page->forceFill(['status' => PageStatus::Draft, 'publish_at' => null, 'draft_blocks' => $page->workingBlocks(), 'updated_by' => $user->id])->save();
    }

    public function restore(Page $page, PageVersion $version, User $user): void
    {
        DB::transaction(function () use ($page, $version, $user) {
            $page->forceFill(['draft_blocks' => $version->blocks, 'updated_by' => $user->id])->save();
            $this->snapshot($page, $version->blocks, $user, 'Restauration de la v'.$version->number);
        });
    }

    /** @param  array<int, array<string, mixed>>  $blocks */
    public function snapshot(Page $page, array $blocks, User $user, string $note): PageVersion
    {
        $number = (int) PageVersion::query()->where('builder_page_id', $page->id)->max('number') + 1;
        $version = PageVersion::query()->create([
            'builder_page_id' => $page->id, 'number' => $number, 'title' => $page->title,
            'note' => $note, 'blocks' => $blocks, 'user_id' => $user->id,
        ]);
        PageVersion::query()->where('builder_page_id', $page->id)->where('number', '<=', $number - self::KEEP_VERSIONS)->delete();

        return $version;
    }

    /** @param  array<int, array<string, mixed>>  $blocks */
    private function logHtml(Page $page, array $blocks, User $user): void
    {
        if ($this->htmlIds($blocks) !== []) {
            activity('constructeur')->causedBy($user)->performedOn($page)->log('Bloc HTML personnalisé enregistré');
        }
    }
}
