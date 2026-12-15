<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organisation\Services\Insights;
use App\Modules\Organisation\Services\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/** Tableau de bord, accompagnements, indicateurs et facturation de l'organisation. */
class OverviewController extends Controller
{
    public function __construct(private readonly OrganizationContext $context, private readonly Insights $insights) {}

    /** Données du tableau de bord (JSON : la page `/organisation` est rendue par le socle). */
    public function summary(Request $request): JsonResponse
    {
        $org = $this->context->for($request->user());

        return response()->json(['organization' => $org !== null ? $this->insights->summary($org) : null]);
    }

    public function mission(Request $request): Response
    {
        $org = $this->context->require($request->user());

        return Inertia::render('Organisation/Mission', ['organization' => $org->name, 'missions' => $this->insights->missions($org)]);
    }

    public function impact(Request $request): Response
    {
        $org = $this->context->require($request->user());

        return Inertia::render('Organisation/Impact', ['organization' => $org->name, 'summary' => $this->insights->summary($org), 'certificates' => $this->insights->certificates($org)]);
    }

    public function billing(Request $request): Response
    {
        $org = $this->context->require($request->user());
        $orders = $this->insights->orders($org);
        $me = $request->user()->id;
        $orders['invoices'] = array_map(function (array $i) use ($me) {
            $mine = $i['user_id'] === $me;
            unset($i['user_id']);
            $i['mine'] = $mine;
            $i['url'] = $mine && Route::has('invoices.download') ? route('invoices.download', $i['id']) : null;

            return $i;
        }, $orders['invoices']);

        return Inertia::render('Organisation/Billing', ['organization' => $org->name, 'orders' => $orders['orders'], 'invoices' => $orders['invoices'], 'quotes' => $this->insights->quotes($org)]);
    }
}
