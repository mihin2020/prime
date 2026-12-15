<?php

declare(strict_types=1);

namespace App\Modules\Ia\Services\Providers;

/** Pilote de démonstration : réponses déterministes, aucun appel réseau. */
class SimulatedProvider implements AiProvider
{
    public function key(): string
    {
        return 'simulated';
    }

    public function label(): string
    {
        return 'Simulateur (démonstration)';
    }

    public function generate(string $system, string $user, int $maxTokens, string $feature = ''): AiResult
    {
        $text = match ($feature) {
            'plan' => $this->plan($user),
            'lesson' => $this->lesson($user),
            'quiz' => $this->quiz($user),
            'summary' => 'Résumé (démonstration) : '.$this->sentences($user, 3),
            'rephrase' => 'Version reformulée (démonstration) : '.$this->sentences($user, 4),
            'qa' => $this->qa($user),
            'path' => $this->path($user),
            default => 'OK',
        };

        return new AiResult($text, (int) ceil(mb_strlen($system.$user) / 4), (int) ceil(mb_strlen($text) / 4));
    }

    private function field(string $user, string $label): string
    {
        return preg_match('/^'.$label.'\s*:\s*(.+)$/miu', $user, $m) === 1 ? trim($m[1]) : '';
    }

    private function plan(string $user): string
    {
        $subject = $this->field($user, 'Sujet') ?: 'la formation';
        $chapters = [];
        foreach (['Introduction et enjeux', 'Notions fondamentales', 'Mise en pratique', 'Évaluation et suivi'] as $i => $name) {
            $chapters[] = ['title' => 'Chapitre '.($i + 1).' : '.$name, 'lessons' => ["Présentation : $subject", 'Exemples concrets', 'Exercice d’application']];
        }

        return json_encode(['chapters' => $chapters], JSON_UNESCAPED_UNICODE);
    }

    private function lesson(string $user): string
    {
        $subject = $this->field($user, 'Sujet') ?: 'le thème';

        return "Introduction\nCette leçon présente $subject et les repères à connaître (texte de démonstration).\n\n1. Les notions de base\n2. Un exemple concret\n3. Les erreurs fréquentes\n\nPoints clés\n- Définir le vocabulaire\n- Appliquer sur un cas réel\n- Vérifier ses acquis";
    }

    private function quiz(string $user): string
    {
        $base = $this->sentences($user, 5) ?: 'le contenu de la leçon';
        $questions = [];
        for ($i = 1; $i <= 5; $i++) {
            $questions[] = [
                'question' => "Question $i (démonstration) : quelle affirmation correspond au texte ?",
                'choices' => ['Affirmation conforme au texte', 'Affirmation contraire au texte', 'Affirmation hors sujet', 'Aucune de ces réponses'],
                'answer' => 0,
                'explanation' => mb_substr($base, 0, 120),
            ];
        }

        return json_encode(['questions' => $questions], JSON_UNESCAPED_UNICODE);
    }

    private function qa(string $user): string
    {
        $context = preg_match('/<contexte>(.*?)<\/contexte>/su', $user, $m) === 1 ? $m[1] : '';
        $question = trim(str_replace($m[0] ?? '', '', $user));
        $words = array_filter(preg_split('/\W+/u', mb_strtolower($question)) ?: [], fn ($w) => mb_strlen($w) >= 6);
        foreach (preg_split('/(?<=[.!?])\s+/u', $context) ?: [] as $sentence) {
            foreach ($words as $w) {
                if (mb_stripos($sentence, $w) !== false) {
                    return 'D’après le cours : '.trim($sentence);
                }
            }
        }

        return 'Cette question dépasse le contenu du cours auquel vous êtes inscrit. Reformulez-la en lien avec les leçons ou posez-la à votre formateur.';
    }

    private function path(string $user): string
    {
        $done = $this->bullets($user, 'Cours terminés');
        $catalogue = array_values(array_diff($this->bullets($user, 'Catalogue'), $done));
        if ($catalogue === []) {
            return 'Vous avez déjà suivi tout le catalogue actuel. Revenez bientôt : de nouveaux cours seront publiés.';
        }
        $lines = [];
        foreach (array_slice($catalogue, 0, 4) as $i => $title) {
            $lines[] = ($i + 1).'. '.$title.' : prolonge naturellement votre parcours.';
        }

        return implode("\n", $lines);
    }

    /** @return list<string> */
    private function bullets(string $user, string $section): array
    {
        if (preg_match('/^'.$section.'\s*:\s*\n((?:- .*\n?)*)/mu', $user, $m) !== 1) {
            return [];
        }

        return array_map(fn ($l) => trim(substr($l, 2)), array_filter(explode("\n", $m[1]), fn ($l) => str_starts_with($l, '- ')));
    }

    private function sentences(string $user, int $n): string
    {
        $text = preg_replace('/^(Sujet|Public)\s*:.*$/miu', '', $user) ?? $user;
        $parts = preg_split('/(?<=[.!?])\s+/u', trim($text)) ?: [];

        return trim(implode(' ', array_slice($parts, 0, $n)));
    }
}
