<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use App\Models\User;
use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Enums\InstallmentPlan;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Models\CohortSlot;
use App\Modules\Programmes\Models\Programme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Transforme programmes, cohortes et séances en tableaux sérialisables pour Inertia
 * et pour les flux publics. Les dates sont envoyées en ISO 8601 UTC (suffixe Z).
 * Prérequis : relations `programme`, `slots` (et `programme.instructors` pour la fiche) chargées.
 */
class ProgrammePresenter
{
    public static function fcfa(?int $amount): ?string
    {
        return $amount === null ? null : number_format($amount, 0, ',', ' ').' FCFA';
    }

    public static function priceLabel(?int $amount): string
    {
        return self::fcfa($amount) ?? 'Tarif communiqué prochainement';
    }

    public static function iso(?\DateTimeInterface $date): ?string
    {
        return $date === null ? null : CarbonImmutable::instance($date)->utc()->format('Y-m-d\TH:i:s\Z');
    }

    /** @return array<string, mixed> */
    public function programmeSummary(Programme $programme, ?Cohort $next = null): array
    {
        $price = $next?->effectivePrice() ?? $programme->price;

        return [
            'ulid' => $programme->ulid,
            'title' => $programme->title,
            'slug' => $programme->slug,
            'badge' => $programme->badge,
            'color' => $programme->color,
            'subtitle' => $programme->subtitle,
            'sectors' => $programme->sectors ?? [],
            'compliance' => $programme->compliance,
            'visual_url' => $programme->visual_path ? Storage::disk('public')->url($programme->visual_path) : null,
            'url' => route('programmes.show', $programme->slug),
            'next_cohort' => $next ? [
                'ulid' => $next->ulid,
                'name' => $next->name,
                'starts_on' => $next->starts_on->format('Y-m-d'),
                'ends_on' => $next->ends_on->format('Y-m-d'),
                'slots_label' => $next->slotsLabel(),
                'status' => $next->status->value,
                'status_label' => $next->status->label(),
                'seats_left' => $next->seatsLeft(),
            ] : null,
            'price' => $price,
            'price_label' => self::priceLabel($price),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function slots(Cohort $cohort): array
    {
        return $cohort->slots->map(function (CohortSlot $slot) use ($cohort) {
            // Première date réelle de ce créneau, pour convertir l'heure dans le fuseau du visiteur.
            $start = CarbonImmutable::parse($cohort->starts_on->format('Y-m-d'), 'UTC');
            $offset = ($slot->weekday - $start->isoWeekday() + 7) % 7;
            $day = $start->addDays($offset)->format('Y-m-d');

            return [
                'weekday' => $slot->weekday,
                'day_label' => ucfirst(SlotFormatter::DAYS[$slot->weekday]),
                'starts_at' => $slot->startTime(),
                'ends_at' => $slot->endTime(),
                'label' => SlotFormatter::time($slot->startTime()).' – '.SlotFormatter::time($slot->endTime()).' GMT',
                'sample_start_iso' => $day.'T'.$slot->startTime().':00Z',
                'sample_end_iso' => $day.'T'.$slot->endTime().':00Z',
            ];
        })->values()->all();
    }

    /** @return list<array{key: string, label: string, parts: int, amount: ?int, amount_label: ?string}> */
    public function installments(Cohort $cohort): array
    {
        $price = $cohort->effectivePrice();

        return collect($cohort->installment_plans ?: [InstallmentPlan::Full->value])
            ->map(fn (string $key) => InstallmentPlan::tryFrom($key))
            ->filter()
            ->map(function (InstallmentPlan $plan) use ($price) {
                $amount = $price === null ? null : (int) ceil($price / $plan->parts());

                return [
                    'key' => $plan->value,
                    'label' => $plan->label(),
                    'parts' => $plan->parts(),
                    'amount' => $amount,
                    'amount_label' => $amount === null ? null : ($plan->parts() > 1 ? $plan->parts().' × ' : '').self::fcfa($amount),
                ];
            })->values()->all();
    }

    /** @return array<string, mixed> */
    public function cohort(Cohort $cohort, ?User $viewer = null): array
    {
        $programme = $cohort->programme;
        $access = $cohort->recording_access_months;

        return [
            'ulid' => $cohort->ulid,
            'name' => $cohort->name,
            'starts_on' => $cohort->starts_on->format('Y-m-d'),
            'ends_on' => $cohort->ends_on->format('Y-m-d'),
            'status' => $cohort->status->value,
            'status_label' => $cohort->status->label(),
            'status_tone' => $cohort->status->tone(),
            'slots' => $this->slots($cohort),
            'slots_label' => $cohort->slotsLabel(),
            'slots_short' => SlotFormatter::short($cohort->slots),
            'capacity' => $cohort->capacity,
            'seats_taken' => $cohort->seatsTaken(),
            'seats_left' => $cohort->seatsLeft(),
            'price' => $cohort->effectivePrice(),
            'price_label' => self::priceLabel($cohort->effectivePrice()),
            'installments' => $this->installments($cohort),
            'enrollment_deadline' => $cohort->enrollment_deadline?->format('Y-m-d'),
            'allow_late_enrollment' => $cohort->allow_late_enrollment,
            'recording_access_label' => $access === null ? 'Illimité' : $access.' mois après la fin',
            'rules' => [
                'min_attendance_percent' => $cohort->min_attendance_percent,
                'final_validation' => $cohort->final_validation->value,
                'final_validation_label' => $cohort->final_validation === FinalValidation::Assessment && $cohort->final_min_score
                    ? 'Évaluation finale (note minimale '.$cohort->final_min_score.' %)'
                    : $cohort->final_validation->label(),
            ],
            'purchasable' => $cohort->isPurchasable($viewer),
            'block_reason' => $cohort->purchaseBlockReason($viewer),
            'short_url' => route('programmes.short', $cohort->short_code),
            'qr_png' => route('programmes.qr', ['programme' => $programme->slug, 'cohort' => $cohort->ulid, 'format' => 'png']),
            'qr_svg' => route('programmes.qr', ['programme' => $programme->slug, 'cohort' => $cohort->ulid, 'format' => 'svg']),
            'ics_url' => route('programmes.cohort.ics', ['programme' => $programme->slug, 'cohort' => $cohort->ulid]),
        ];
    }

    /** @return array<string, mixed> données publiques d'une séance (jamais le lien de réunion) */
    public function session(CohortSession $session): array
    {
        return [
            'ulid' => $session->ulid,
            'number' => $session->number,
            'title' => $session->title,
            'starts_at' => self::iso($session->starts_at),
            'ends_at' => self::iso($session->ends_at),
            'original_starts_at' => self::iso($session->original_starts_at),
            'status' => $session->status->value,
            'status_label' => $session->status->label(),
            'status_tone' => $session->status->tone(),
            'ics_url' => route('programmes.session.ics', $session->ulid),
        ];
    }

    /** @return array{name: string, initials: string, job_title: ?string} */
    public function instructor(User $user): array
    {
        return ['name' => $user->name, 'initials' => $user->initials(), 'job_title' => $user->job_title];
    }
}
