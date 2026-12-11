<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Preuve de virement (§20.6) : PDF, JPG ou PNG, 5 Mo, type réel vérifié sur le contenu. */
class ProofUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // « mimetypes » contrôle le type détecté à partir du contenu (finfo), pas l'extension.
            'proof' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile || ! array_key_exists((string) self::detectMime($value), self::ALLOWED)) {
                    $fail('Formats acceptés : PDF, JPG ou PNG.');
                }
            }],
        ];
    }

    public const ALLOWED = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** Type réel lu dans le contenu du fichier (finfo), indépendamment du nom et de l'en-tête envoyé. */
    public static function detectMime(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        return $path ? ((new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: null) : null;
    }

    public function messages(): array
    {
        return [
            'proof.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
            'proof.mimes' => 'Formats acceptés : PDF, JPG ou PNG.',
        ];
    }
}
