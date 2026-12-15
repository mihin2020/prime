<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Services;

use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\SeatAssigned;
use App\Modules\Organisation\Models\Member;
use App\Modules\Organisation\Models\Organization;
use App\Modules\Organisation\Models\Seat;
use App\Modules\Organisation\Models\SeatRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Inscriptions de groupe : achat de N places puis affectation aux collaborateurs (CDC §16.10). */
class SeatService
{
    public const SOURCE_PREFIX = 'org:';

    /**
     * Prépare l'achat : mémorise les collaborateurs choisis et renvoie les paramètres du panier.
     *
     * @param  array<int, string>  $memberUlids
     * @return array{type: string, ulid: string, quantity: int, source: string}
     */
    public function prepare(Organization $organization, string $type, string $ulid, array $memberUlids): array
    {
        $resolver = app(PurchasableResolver::class);
        abort_unless(in_array($type, ['cohort', 'course'], true) && $resolver->has($type) && $resolver->find($type, $ulid) !== null, 422, 'Cet élément est introuvable.');

        $members = Member::query()->where('organization_id', $organization->id)->whereIn('ulid', $memberUlids)
            ->where('status', 'active')->whereNotNull('user_id')->get();
        abort_if($members->isEmpty() || $members->count() > 100, 422, 'Choisissez au moins un collaborateur actif.');

        $request = SeatRequest::query()->create([
            'organization_id' => $organization->id, 'type' => $type, 'subject_ulid' => $ulid,
            'quantity' => $members->count(), 'member_ids' => $members->pluck('id')->all(), 'status' => 'pending',
        ]);

        return ['type' => $type, 'ulid' => $ulid, 'quantity' => $members->count(), 'source' => self::SOURCE_PREFIX.$request->ulid];
    }

    /** Commande payée : crée les places puis les affecte (idempotent, rejouable). */
    public function fulfil(OrderPaid $event): void
    {
        foreach ($event->items as $item) {
            $source = (string) ($item['source'] ?? '');
            if (! str_starts_with($source, self::SOURCE_PREFIX) || empty($item['order_item_id'])) {
                continue;
            }
            $assigned = [];
            DB::transaction(function () use ($event, $item, $source, &$assigned): void {
                $request = SeatRequest::query()->where('ulid', substr($source, strlen(self::SOURCE_PREFIX)))->lockForUpdate()->first();
                if ($request === null || $request->status !== 'pending') {
                    return;
                }
                $organization = Organization::query()->whereKey($request->organization_id)->where('owner_user_id', $event->userId)->first();
                if ($organization === null || $request->type !== $item['type'] || $request->subject_ulid !== $item['ulid']) {
                    Log::warning('Organisation : commande de places non conforme à la demande.', ['order' => $event->orderUlid, 'source' => $source]);

                    return;
                }
                if (Seat::query()->where('order_item_id', $item['order_item_id'])->exists()) {
                    return;
                }
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                $memberIds = array_values($request->member_ids);
                $members = Member::query()->where('organization_id', $organization->id)->whereIn('id', $memberIds)->whereNotNull('user_id')->get()->keyBy('id');

                for ($position = 1; $position <= $quantity; $position++) {
                    $member = $members->get($memberIds[$position - 1] ?? 0);
                    $seat = Seat::query()->create([
                        'organization_id' => $organization->id, 'type' => $item['type'], 'subject_ulid' => $item['ulid'],
                        'order_item_id' => $item['order_item_id'], 'position' => $position,
                        'user_id' => $member?->user_id, 'status' => $member ? 'assigned' : 'available', 'assigned_at' => $member ? now() : null,
                    ]);
                    if ($member !== null) {
                        $assigned[] = $seat;
                    }
                }
                $request->forceFill(['status' => 'fulfilled'])->save();
            });
            foreach ($assigned as $seat) {
                SeatAssigned::dispatch((int) $seat->user_id, $seat->type, $seat->subject_ulid, $seat->order_item_id, 'organisation');
            }
        }
    }

    /** Affecte une place disponible à un collaborateur actif de la même organisation. */
    public function assign(Seat $seat, Member $member): bool
    {
        if ($seat->status !== 'available' || $member->organization_id !== $seat->organization_id || ! $member->isActive() || $member->user_id === null) {
            return false;
        }
        $duplicate = Seat::query()->where('organization_id', $seat->organization_id)->where('type', $seat->type)
            ->where('subject_ulid', $seat->subject_ulid)->where('user_id', $member->user_id)->exists();
        if ($duplicate) {
            return false;
        }
        $seat->forceFill(['user_id' => $member->user_id, 'status' => 'assigned', 'assigned_at' => now()])->save();
        SeatAssigned::dispatch((int) $member->user_id, $seat->type, $seat->subject_ulid, $seat->order_item_id, 'organisation');

        return true;
    }
}
