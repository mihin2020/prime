<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Changement de langue du site (français ou anglais), gardé un an et sur le compte connecté. */
class LocaleController
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back(fallback: route('home'))->withCookie(cookie('locale', $locale, 60 * 24 * 365));
    }
}
