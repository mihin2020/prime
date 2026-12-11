import { usePage } from '@inertiajs/vue3';

/**
 * Champs anti-spam à joindre à chaque formulaire public (FORM-05) :
 * `website` (champ piège, doit rester vide) et `_t` (heure d'affichage chiffrée,
 * partagée par le serveur dans la prop `formGuard`).
 */
export function spamFields(): { website: string; _t: string } {
    const page = usePage();
    return { website: '', _t: String(page.props.formGuard ?? '') };
}

/** Rafraîchit le jeton après un envoi (la page renvoie un nouveau jeton). */
export function currentGuard(): string {
    return String(usePage().props.formGuard ?? '');
}
