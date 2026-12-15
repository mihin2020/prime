<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/** Intention d'achat de places : relie le panier au paiement (source `org:<ulid>`). */
class SeatRequest extends Model
{
    use HasPublicUlid;

    protected $table = 'organization_seat_requests';

    protected $fillable = ['organization_id', 'type', 'subject_ulid', 'quantity', 'member_ids', 'status'];

    protected function casts(): array
    {
        return ['member_ids' => 'array', 'quantity' => 'integer'];
    }
}
