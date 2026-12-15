<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Support;

use App\Modules\Constructeur\Models\Menu;
use Illuminate\Support\Facades\Cache;

/** Lecture (mise en cache) des menus exposés à toutes les pages Inertia. */
class MenuStore
{
    private const KEY = 'builder.menus';

    /** @return array<string, array<int, array<string, mixed>>> */
    public static function all(): array
    {
        return Cache::remember(self::KEY, 3600, function () {
            $menus = array_fill_keys(array_keys(Menu::LOCATIONS), []);
            foreach (Menu::query()->get() as $m) {
                $menus[$m->location] = $m->items;
            }

            return $menus;
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
