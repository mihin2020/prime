<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use App\Modules\Site\Http\Requests\StoreContactRequest;
use App\Modules\Site\Models\ContactMessage;
use App\Modules\Site\Notifications\ContactMessageReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Public/Contact', ['subjects' => StoreContactRequest::SUBJECTS]);
    }

    public function store(StoreContactRequest $request, SettingsRepository $settings): RedirectResponse
    {
        $contact = ContactMessage::query()->create([
            ...$request->safe()->only(['name', 'email', 'phone', 'subject', 'message']),
            'consented_at' => now(),
        ]);

        $to = (string) $settings->get('email');
        if ($to !== '') {
            Notification::route('mail', $to)->notify(new ContactMessageReceived($contact));
        }

        return redirect()->route('contact')->with('success', 'Merci, votre message a bien été envoyé. Nous vous répondons sous 24 h ouvrées.');
    }
}
