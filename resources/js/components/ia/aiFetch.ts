function xsrf(): string {
    const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

export interface AiReply<T> {
    ok: boolean;
    status: number;
    data: T | null;
    message: string | null;
}

/** POST JSON vers une route IA ; les erreurs sont toujours renvoyées sous forme de message lisible. */
export async function postAi<T>(url: string, body: Record<string, unknown> = {}): Promise<AiReply<T>> {
    try {
        const res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify(body),
        });
        const json = await res.json().catch(() => ({}));
        if (res.ok) {
            return { ok: true, status: res.status, data: json as T, message: null };
        }
        const first = json?.errors ? (Object.values(json.errors)[0] as string[])[0] : null;
        const fallback = res.status === 419 ? 'Session expirée : rechargez la page.' : 'La requête a échoué. Réessayez.';
        return { ok: false, status: res.status, data: null, message: json?.message && !json?.errors ? json.message : (first ?? fallback) };
    } catch {
        return { ok: false, status: 0, data: null, message: 'Connexion impossible. Vérifiez votre réseau et réessayez.' };
    }
}
