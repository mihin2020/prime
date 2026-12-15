<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use App\Core\Contracts\PublicFeeds;
use App\Modules\Constructeur\Models\Form;

/** Données dynamiques nécessaires au rendu d'un arbre de blocs (flux publics et formulaires). */
class PageData
{
    public function __construct(private readonly PublicFeeds $feeds) {}

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array{feeds: array<string, array<int, array<string, mixed>>>, forms: array<string, array<string, mixed>>}
     */
    public function forBlocks(array $blocks): array
    {
        $types = [];
        $forms = [];
        $walk = function (array $list) use (&$walk, &$types, &$forms): void {
            foreach ($list as $b) {
                $types[$b['type'] ?? ''] = max($types[$b['type'] ?? ''] ?? 0, (int) (($b['props']['limit'] ?? 6)));
                if (($b['type'] ?? '') === 'form' && ! empty($b['props']['form_id'])) {
                    $forms[$b['props']['form_id']] = true;
                }
                $walk($b['children'] ?? []);
            }
        };
        $walk($blocks);

        $feeds = [];
        foreach (BlockCatalog::FEEDS as $type => $key) {
            if (isset($types[$type])) {
                $feeds[$type] = $this->feeds->get($key, max(1, min(12, $types[$type])));
            }
        }

        $formData = [];
        if ($forms !== []) {
            foreach (Form::query()->whereIn('ulid', array_keys($forms))->where('is_active', true)->get() as $f) {
                $formData[$f->ulid] = self::present($f);
            }
        }

        return ['feeds' => $feeds, 'forms' => $formData];
    }

    /** @return array<string, mixed> */
    public static function present(Form $f): array
    {
        return ['id' => $f->ulid, 'name' => $f->name, 'fields' => $f->fields, 'submit_label' => $f->submit_label, 'success_message' => $f->success_message];
    }
}
