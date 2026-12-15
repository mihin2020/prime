<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

/** Livrable d'une mission (fichier stocké sur le disque privé). */
class Deliverable extends Model
{
    use HasPublicUlid;

    protected $table = 'crm_mission_deliverables';

    protected $fillable = ['mission_id', 'step_id', 'name', 'path', 'mime', 'size', 'uploaded_by'];

    protected $hidden = ['path'];
}
