import { isRecord } from '../lib/guards';
import type { SystemHealth } from '../types';

export const SYSTEM_ONLINE_EVENT = 'e-agenda:system-online';

const HEALTH_TIMEOUT = 6_000;

export async function fetchSystemHealth(signal?: AbortSignal): Promise<SystemHealth> {
    const controller = new AbortController();
    const handleExternalAbort = () => controller.abort();

    if (signal) {
        if (signal.aborted) {
            controller.abort();
        } else {
            signal.addEventListener('abort', handleExternalAbort);
        }
    }

    const timeoutId = setTimeout(() => controller.abort(), HEALTH_TIMEOUT);

    try {
        const response = await fetch('/up', {
            cache: 'no-store',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        });

        let payload: unknown = null;

        try {
            payload = await response.json();
        } catch {
            payload = null;
        }

        const code = isRecord(payload) && typeof payload.code === 'string' ? payload.code : null;

        if (response.ok) {
            return { status: 'online', code: null };
        }

        if (response.status === 503) {
            return {
                status: code === 'database_unavailable' ? 'database_unavailable' : 'server_unavailable',
                code: code ?? 'health_unavailable',
            };
        }

        return { status: 'server_unavailable', code: code ?? `http_${response.status}` };
    } catch {
        return { status: 'server_unavailable', code: 'health_unreachable' };
    } finally {
        clearTimeout(timeoutId);
        signal?.removeEventListener('abort', handleExternalAbort);
    }
}
