<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'course' => ['required', 'string', 'size:26'],
            'question' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
