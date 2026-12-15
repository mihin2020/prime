<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Models;

use App\Core\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasPublicUlid;

    protected $table = 'builder_media';

    protected $fillable = ['ulid', 'path', 'original_name', 'mime', 'size', 'alt', 'user_id'];

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
