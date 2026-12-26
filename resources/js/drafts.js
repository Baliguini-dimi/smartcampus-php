/* A local draft for forms filled in class. It leaves the phone only when the person sends it. */
export function draft(key) {
    const name = `draft:${key}`;
    return {
        read() { try { return JSON.parse(localStorage.getItem(name)); } catch { return null; } },
        save(value) { try { localStorage.setItem(name, JSON.stringify(value)); return true; } catch { return false; } },
        clear() { try { localStorage.removeItem(name); } catch { /* storage refused */ } },
    };
}

/** Marks left on a shared phone must not be readable after signing out. */
export function forgetDrafts() {
    try { Object.keys(localStorage).filter((name) => name.startsWith('draft:')).forEach((name) => localStorage.removeItem(name)); } catch { /* storage refused */ }
}

/** Sends JSON. Answers { ok, status, data }, and status 0 when the network is missing. */
export async function send(url, body, method = 'POST') {
    try {
        const response = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(body),
        });
        return { ok: response.ok, status: response.status, data: await response.json().catch(() => ({})) };
    } catch {
        return { ok: false, status: 0, data: {} };
    }
}

export const failure = ({ status, data }) => {
    if (status === 0) return 'Pas de réseau. Votre brouillon est gardé sur ce téléphone, renvoyez-le plus tard.';
    if (status === 419 || status === 401) return 'Votre session est terminée. Reconnectez-vous : le brouillon est gardé.';
    return Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? 'L’envoi a échoué. Réessayez.';
};
