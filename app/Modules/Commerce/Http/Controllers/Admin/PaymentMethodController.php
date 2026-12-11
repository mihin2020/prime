<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Gateways\GatewayRegistry;
use App\Modules\Commerce\Http\Requests\PaymentMethodRequest;
use App\Modules\Commerce\Services\CommerceSettings;
use Illuminate\Http\RedirectResponse;

/** Paramétrage des pilotes (PAY-01, SEC-PAY-03) : la clé API est chiffrée et jamais renvoyée à l'écran. */
class PaymentMethodController extends Controller
{
    public function update(PaymentMethodRequest $request, string $driver, GatewayRegistry $gateways, CommerceSettings $settings): RedirectResponse
    {
        $gateway = $gateways->find($driver) ?? abort(404);
        $prefix = 'gateway.'.$gateway->key().'.';

        $settings->set($prefix.'enabled', $request->boolean('enabled'));
        $settings->set($prefix.'mode', $request->string('mode')->toString());
        foreach (array_keys($gateway->configFields()) as $field) {
            $settings->set($prefix.$field, trim((string) ($request->input('fields.'.$field) ?? '')) ?: null);
        }
        if ($request->filled('api_key')) {
            $settings->set($prefix.'api_key', $request->string('api_key')->toString(), secret: true);
        }

        activity('commerce')->causedBy($request->user())
            ->withProperties(['driver' => $driver, 'enabled' => $request->boolean('enabled'), 'mode' => $request->input('mode'), 'api_key_changed' => $request->filled('api_key')])
            ->log('Moyen de paiement modifié');

        return back()->with('success', '« '.$gateway->label().' » mis à jour.');
    }
}
