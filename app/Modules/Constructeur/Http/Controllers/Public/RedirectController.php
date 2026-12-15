<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Constructeur\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Route de repli : applique une redirection enregistrée avant de renvoyer l'erreur 404 (CMS-03). */
class RedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $path = Redirect::normalize('/'.ltrim($request->path(), '/'));
        $redirect = Redirect::query()->where('from_path', $path)->first();
        abort_if($redirect === null, 404);

        Redirect::query()->whereKey($redirect->id)->increment('hits');

        return redirect()->to($redirect->to_path, $redirect->status_code);
    }
}
