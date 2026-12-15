<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Requests;

use App\Modules\Cours\Enums\GradingMode;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\VideoSource;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\VideoEmbed;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Leçon du curriculum (§8.3, champs par type). Fichiers vérifiés sur leur contenu (SEC-FILE-01). */
class LessonRequest extends FormRequest
{
    public const DOCUMENT_MIMES = 'pdf,docx,pptx,xlsx';

    public function authorize(): bool
    {
        return true;
    }

    /** Une leçon peut changer de forme (lecture, vidéo, document…) ; un quiz ou un devoir garde la sienne. */
    public function lessonType(): LessonType
    {
        $lesson = $this->route('lesson');

        $asked = LessonType::tryFrom((string) $this->input('type'));
        if (! $lesson instanceof CourseLesson) {
            return $asked ?? LessonType::Text;
        }
        $fixed = [LessonType::Quiz, LessonType::Assignment];

        return $asked === null || in_array($asked, $fixed, true) || in_array($lesson->type, $fixed, true) ? $lesson->type : $asked;
    }

    public function rules(): array
    {
        $type = $this->lessonType();

        return [
            'type' => [$this->route('lesson') ? 'nullable' : 'required', Rule::enum(LessonType::class)],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'summary' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'is_preview' => ['boolean'],
            'is_required' => ['boolean'],
            'drip_days' => ['nullable', 'integer', 'min:0', 'max:730'],
            'available_on' => ['nullable', 'date'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer', 'min:0', 'max:20'],
            'content' => ['nullable', 'string', 'max:200000'],
            'video_source' => [$type === LessonType::Video ? 'required' : 'nullable', Rule::enum(VideoSource::class)],
            'video_url' => ['nullable', 'url:https', 'max:500'],
            'file' => ['nullable', 'file', ...match ($type) {
                LessonType::Video => ['max:512000', 'mimes:mp4', 'extensions:mp4'],
                LessonType::Document => ['max:51200', 'mimes:'.self::DOCUMENT_MIMES, 'extensions:'.self::DOCUMENT_MIMES],
                default => ['prohibited'],
            }],
            'auto_meeting' => ['boolean'],
            // Séance en direct : le lien est facultatif si la réunion est créée automatiquement.
            'external_url' => [$type === LessonType::Link || ($type === LessonType::Live && ! $this->boolean('auto_meeting')) ? 'required' : 'nullable', 'url:https', 'max:500'],
            'live_starts_at' => [$type === LessonType::Live ? 'required' : 'nullable', 'date'],
            // Devoir (§9.2)
            'instructions' => ['nullable', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date'],
            'grading' => ['nullable', Rule::enum(GradingMode::class)],
            'pass_score' => ['nullable', 'integer', 'min:0', 'max:20'],
            'allow_text' => ['boolean'],
            'max_files' => ['nullable', 'integer', 'min:0', 'max:5'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:20480', 'mimes:pdf,docx,pptx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,pptx,xlsx,jpg,jpeg,png'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v): void {
            $type = $this->lessonType();
            if ($type === LessonType::Video && $this->input('video_source') !== VideoSource::File->value) {
                if (VideoEmbed::provider($this->input('video_url')) === null) {
                    $v->errors()->add('video_url', 'Indiquez une adresse YouTube ou Vimeo valide.');
                }
            }
            if ($type === LessonType::Live && $this->filled('video_url') && VideoEmbed::provider($this->input('video_url')) === null) {
                $v->errors()->add('video_url', 'Le replay doit être une adresse YouTube ou Vimeo.');
            }
            $lesson = $this->route('lesson');
            $hasFile = $lesson instanceof CourseLesson && $lesson->type === $type && $lesson->file_path !== null;
            $needsFile = ($type === LessonType::Video && $this->input('video_source') === VideoSource::File->value) || $type === LessonType::Document;
            if ($needsFile && ! $hasFile && ! $this->hasFile('file')) {
                $v->errors()->add('file', 'Joignez le fichier de la leçon.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'external_url.required' => 'Indiquez l’adresse du lien.',
            'title.required' => 'Donnez un titre à la leçon.',
            'file.mimes' => 'Format de fichier refusé pour ce type de leçon.',
            'file.extensions' => 'Format de fichier refusé pour ce type de leçon.',
            'attachments.*.mimes' => 'Pièce jointe refusée : PDF, DOCX, PPTX, XLSX, JPG ou PNG.',
        ];
    }
}
