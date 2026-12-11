<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stevebauman\Purify\Facades\Purify;

/**
 * Page de contenu simple (pages légales). Le contenu est purifié à l'enregistrement.
 *
 * @property string $slug
 * @property string $title
 * @property string $body
 */
class Page extends Model
{
    use HasPublicUlid, SoftDeletes;

    /** Pages légales attendues par le pied de page (slug => nom de route). */
    public const LEGAL = [
        'mentions-legales' => 'pages.legal',
        'confidentialite' => 'pages.privacy',
        'cgv' => 'pages.terms',
        'cookies' => 'pages.cookies',
    ];

    protected $table = 'site_pages';

    protected $attributes = ['needs_legal_review' => true];

    protected $fillable = ['slug', 'title', 'summary', 'body', 'needs_legal_review'];

    protected function casts(): array
    {
        return ['needs_legal_review' => 'boolean'];
    }

    protected function body(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Purify::clean((string) $value));
    }
}
