<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\ContactStatus;
use App\Modules\Site\Http\Requests\Admin\UpdateContactStatusRequest;
use App\Modules\Site\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Messages reçus par le formulaire de contact. */
class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $status = ContactStatus::tryFrom((string) $request->query('status', ''));

        return Inertia::render('Admin/Site/Messages/Index', [
            'messages' => ContactMessage::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (ContactMessage $m) => [
                    'id' => $m->ulid, 'name' => $m->name, 'email' => $m->email, 'subject' => $m->subject,
                    'status' => $m->status->value, 'status_label' => $m->status->label(),
                    'created_at' => $m->created_at?->toIso8601String(),
                ]),
            'statuses' => self::statuses(),
            'filters' => ['status' => $status?->value],
        ]);
    }

    public function show(ContactMessage $message): Response
    {
        return Inertia::render('Admin/Site/Messages/Show', [
            'message' => [
                'id' => $message->ulid, 'name' => $message->name, 'email' => $message->email, 'phone' => $message->phone,
                'subject' => $message->subject, 'message' => $message->message,
                'status' => $message->status->value, 'status_label' => $message->status->label(),
                'created_at' => $message->created_at?->toIso8601String(),
                'consented_at' => $message->consented_at?->toIso8601String(),
                'handled_at' => $message->handled_at?->toIso8601String(),
            ],
            'statuses' => self::statuses(),
        ]);
    }

    public function update(UpdateContactStatusRequest $request, ContactMessage $message): RedirectResponse
    {
        $status = ContactStatus::from($request->validated('status'));
        $message->forceFill([
            'status' => $status,
            'handled_at' => $status === ContactStatus::Handled ? ($message->handled_at ?? now()) : null,
        ])->save();

        return back()->with('success', 'Statut mis à jour : '.$status->label().'.');
    }

    /** @return array<int, array{value: string, label: string}> */
    private static function statuses(): array
    {
        return array_map(fn (ContactStatus $s) => ['value' => $s->value, 'label' => $s->label()], ContactStatus::cases());
    }
}
