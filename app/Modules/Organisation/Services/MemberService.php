<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Services;

use App\Models\User;
use App\Modules\Organisation\Models\Member;
use App\Modules\Organisation\Models\Organization;
use App\Modules\Organisation\Notifications\MemberInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

/** Invitation, import CSV et activation des collaborateurs. */
class MemberService
{
    public const CSV_MAX_ROWS = 200;

    public function invite(Organization $organization, string $name, string $email, ?string $phone = null, string $role = 'member'): Member
    {
        $email = mb_strtolower(trim($email));
        $member = Member::query()->create([
            'organization_id' => $organization->id, 'name' => $name, 'email' => $email, 'phone' => $phone,
            'role' => $role, 'status' => 'invited', 'invited_at' => now(),
        ]);
        // Compte déjà existant avec cette adresse : le collaborateur est rattaché à la première connexion via le lien.
        $this->sendInvitation($member, $organization);

        return $member;
    }

    public function sendInvitation(Member $member, Organization $organization): void
    {
        Notification::route('mail', $member->email)->notify(new MemberInvitation($member, $organization->name));
        $member->forceFill(['invited_at' => now()])->save();
    }

    /**
     * Import CSV (nom, e-mail, téléphone) : 200 lignes maximum, validation ligne par ligne.
     *
     * @return array{imported: int, errors: array<int, array{line: int, message: string}>, rows: int}
     */
    public function importCsv(Organization $organization, string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = array_values(array_filter(preg_split('/\R/', $content) ?: [], fn ($l) => trim($l) !== ''));
        if ($lines === []) {
            return ['imported' => 0, 'errors' => [['line' => 1, 'message' => 'Le fichier est vide.']], 'rows' => 0];
        }
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $first = array_map(fn ($c) => mb_strtolower(trim((string) $c)), str_getcsv($lines[0], $delimiter));
        $hasHeader = in_array('email', $first, true) || in_array('e-mail', $first, true) || in_array('nom', $first, true);
        $dataLines = $hasHeader ? array_slice($lines, 1) : $lines;
        $offset = $hasHeader ? 2 : 1;

        if (count($dataLines) > self::CSV_MAX_ROWS) {
            return ['imported' => 0, 'rows' => count($dataLines), 'errors' => [['line' => 0, 'message' => 'Le fichier dépasse '.self::CSV_MAX_ROWS.' lignes : découpez-le en plusieurs fichiers.']]];
        }

        $existing = Member::query()->where('organization_id', $organization->id)->pluck('email')->map(fn ($e) => mb_strtolower($e))->flip()->all();
        $errors = [];
        $imported = 0;
        foreach ($dataLines as $i => $line) {
            $n = $i + $offset;
            $cols = array_map('trim', str_getcsv($line, $delimiter));
            $row = ['name' => $cols[0] ?? '', 'email' => mb_strtolower($cols[1] ?? ''), 'phone' => ($cols[2] ?? '') ?: null];
            $v = Validator::make($row, ['name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:190'], 'phone' => ['nullable', 'string', 'max:40']], [], ['name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone']);
            if ($v->fails()) {
                $errors[] = ['line' => $n, 'message' => $v->errors()->first()];

                continue;
            }
            if (isset($existing[$row['email']])) {
                $errors[] = ['line' => $n, 'message' => 'Cette adresse e-mail est déjà enregistrée dans votre organisation.'];

                continue;
            }
            $this->invite($organization, $row['name'], $row['email'], $row['phone']);
            $existing[$row['email']] = true;
            $imported++;
        }

        return ['imported' => $imported, 'errors' => $errors, 'rows' => count($dataLines)];
    }

    /** Crée (ou rattache) le compte apprenant à l'acceptation de l'invitation. */
    public function accept(Member $member, string $name, string $password): User
    {
        return DB::transaction(function () use ($member, $name, $password): User {
            $user = User::query()->where('email', $member->email)->first();
            if ($user === null) {
                $user = new User(['name' => $name, 'email' => $member->email, 'phone' => $member->phone]);
                $user->password = $password;
                $user->email_verified_at = now();
                $user->save();
                $user->assignRole('student');
            }
            $member->forceFill(['user_id' => $user->id, 'status' => 'active', 'joined_at' => now(), 'name' => $name])->save();

            return $user;
        });
    }
}
