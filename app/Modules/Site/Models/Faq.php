<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * Question fréquente classée par thème (CNT-01). La réponse est du texte brut.
 */
class Faq extends Model
{
    use HasPublicUlid;

    protected $table = 'site_faqs';

    protected $attributes = ['position' => 0, 'is_published' => true, 'show_on_home' => false];

    protected $fillable = ['theme', 'question', 'answer', 'position', 'is_published', 'show_on_home'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'show_on_home' => 'boolean'];
    }
}
