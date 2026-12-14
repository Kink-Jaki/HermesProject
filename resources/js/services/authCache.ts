import { firstString, isRecord } from '../lib/guards';
import type { AuthUser } from '../types';

const USER_KEY = 'e-agenda:user';

function storage(): Storage | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        return window.localStorage;
    } catch {
        return null;
    }
}

export function readCachedUser(): AuthUser | null {
    const store = storage();

    if (!store) {
        return null;
    }

    try {
        const raw = store.getItem(USER_KEY);

        if (!raw) {
            return null;
        }

        const parsed: unknown = JSON.parse(raw);

        if (!isRecord(parsed)) {
            return null;
        }

        const name = firstString(parsed, ['name'], '');

        if (name === '') {
            return null;
        }

        const id = parsed.id;

        return {
            id: typeof id === 'string' || typeof id === 'number' ? id : null,
            name,
            email: firstString(parsed, ['email'], ''),
            jabatan: firstString(parsed, ['jabatan'], 'Staf'),
            role: firstString(parsed, ['role'], 'user'),
            unit: firstString(parsed, ['unit'], 'Setda'),
        };
    } catch {
        return null;
    }
}

export function writeCachedUser(user: AuthUser): void {
    const store = storage();

    if (!store) {
        return;
    }

    try {
        store.setItem(USER_KEY, JSON.stringify(user));
    } catch {
        return;
    }
}

export function clearCachedUser(): void {
    const store = storage();

    if (!store) {
        return;
    }

    try {
        store.removeItem(USER_KEY);
    } catch {
        return;
    }
}
