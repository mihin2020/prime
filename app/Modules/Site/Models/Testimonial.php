<?php

declare(strict_types=1);

namespace App\Modules\Site\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * Témoignage client ou apprenant. `is_example` marque les témoignages fictifs
 * de démonstration, à remplacer par de vrais témoignages recueillis avec accord.
 */
class Testimonial extends Model
{
    use HasPublicUlid;

    protected $table = 'site_testimonials';

    protected $attributes = ['rating' => 5, 'position' => 0, 'is_published' => true, 'is_example' => false];

    protected $fillable = ['author_name', 'author_role', 'organization', 'location', 'quote', 'rating', 'position', 'is_published', 'is_example'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'is_example' => 'boolean', 'rating' => 'integer'];
    }
}
