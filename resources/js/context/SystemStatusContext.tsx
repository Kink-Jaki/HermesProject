import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { SERVER_UNAVAILABLE_EVENT } from '../services/http';
import { fetchSystemHealth, SYSTEM_ONLINE_EVENT } from '../services/systemService';
import type { ServerUnavailableDetail, SystemStatus } from '../types';

interface SystemStatusContextValue {
    status: SystemStatus;
    detail: ServerUnavailableDetail | null;
    checking: boolean;
    checkNow: () => Promise<void>;
}

const SystemStatusContext = createContext<SystemStatusContextValue | null>(null);

export function SystemStatusProvider({ children }: { children: ReactNode }) {
    const [status, setStatus] = useState<SystemStatus>('checking');
    const [detail, setDetail] = useState<ServerUnavailableDetail | null>(null);
    const [checking, setChecking] = useState(false);
    const checkingRef = useRef(false);
    const mountedRef = useRef(true);
    const shouldNotifyOnline = useRef(false);

    const checkNow = useCallback(async () => {
        if (checkingRef.current) {
            return;
        }

        checkingRef.current = true;
        setChecking(true);

        try {
            const health = await fetchSystemHealth();

            if (!mountedRef.current) {
                return;
            }

            if (health.status === 'online') {
                setDetail(null);
            } else {
                shouldNotifyOnline.current = true;
                setDetail({
                    code: health.code,
                    status: health.code === 'health_unreachable' ? null : 503,
                });
            }

            setStatus(health.status);
        } finally {
            checkingRef.current = false;

            if (mountedRef.current) {
                setChecking(false);
            }
        }
    }, []);

    useEffect(() => {
        mountedRef.current = true;

        return () => {
            mountedRef.current = false;
        };
    }, []);

    useEffect(() => {
        void checkNow();
    }, [checkNow]);

    useEffect(() => {
        const intervalId = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                void checkNow();
            }
        }, status === 'online' ? 60_000 : 15_000);

        const handleFocus = () => {
            if (document.visibilityState === 'visible') {
                void checkNow();
            }
        };

        window.addEventListener('focus', handleFocus);

        return () => {
            window.clearInterval(intervalId);
            window.removeEventListener('focus', handleFocus);
        };
    }, [status, checkNow]);

    useEffect(() => {
        if (status === 'online' && shouldNotifyOnline.current) {
            shouldNotifyOnline.current = false;
            window.dispatchEvent(new Event(SYSTEM_ONLINE_EVENT));
        }
    }, [status]);

    useEffect(() => {
        const handleUnavailable = (event: Event) => {
            const detailValue = event instanceof CustomEvent
                ? (event.detail as ServerUnavailableDetail)
                : null;

            shouldNotifyOnline.current = true;
            setDetail(detailValue);
            setStatus(detailValue?.code === 'database_unavailable' ? 'database_unavailable' : 'server_unavailable');
        };

        const handleOffline = () => {
            shouldNotifyOnline.current = true;
            setDetail({ code: 'network_offline', status: null });
            setStatus('offline');
        };

        const handleOnline = () => {
            void checkNow();
        };

        window.addEventListener(SERVER_UNAVAILABLE_EVENT, handleUnavailable);
        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);

        return () => {
            window.removeEventListener(SERVER_UNAVAILABLE_EVENT, handleUnavailable);
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('online', handleOnline);
        };
    }, [checkNow]);

    const value = useMemo<SystemStatusContextValue>(() => ({
        status,
        detail,
        checking,
        checkNow,
    }), [status, detail, checking, checkNow]);

    return <SystemStatusContext.Provider value={value}>{children}</SystemStatusContext.Provider>;
}

export function useSystemStatus(): SystemStatusContextValue {
    const context = useContext(SystemStatusContext);

    if (!context) {
        throw new Error('useSystemStatus harus dipakai di dalam SystemStatusProvider.');
    }

    return context;
}
