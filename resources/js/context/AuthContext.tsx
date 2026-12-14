import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import { clearCachedUser, readCachedUser, writeCachedUser } from '../services/authCache';
import { fetchCurrentUser, isAdminRole, login as loginRequest, logout as logoutRequest } from '../services/authService';
import { getAuthToken, isServiceUnavailable, UNAUTHORIZED_EVENT } from '../services/http';
import { SYSTEM_ONLINE_EVENT } from '../services/systemService';
import type { AuthSession, AuthUser, LoginCredentials } from '../types';

type AuthStatus = 'loading' | 'authenticated' | 'unauthenticated' | 'unavailable';

interface AuthContextValue {
    user: AuthUser | null;
    status: AuthStatus;
    isAdmin: boolean;
    login: (credentials: LoginCredentials) => Promise<AuthSession>;
    logout: () => Promise<void>;
    refresh: () => Promise<AuthUser | null>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
    const [user, setUser] = useState<AuthUser | null>(() => readCachedUser());
    const [status, setStatus] = useState<AuthStatus>(() => (
        getAuthToken() && readCachedUser() ? 'authenticated' : 'loading'
    ));

    const refresh = useCallback(async () => {
        const cachedUser = readCachedUser();

        if (cachedUser) {
            setUser(cachedUser);
        }

        try {
            const currentUser = await fetchCurrentUser();

            setUser(currentUser);
            writeCachedUser(currentUser);
            setStatus('authenticated');

            return currentUser;
        } catch (reason) {
            if (isServiceUnavailable(reason)) {
                const fallbackUser = cachedUser ?? readCachedUser();

                if (fallbackUser && getAuthToken()) {
                    setUser(fallbackUser);
                    setStatus('authenticated');
                } else {
                    setUser(null);
                    setStatus('unavailable');
                }

                return null;
            }

            setUser(null);
            clearCachedUser();
            setStatus('unauthenticated');

            return null;
        }
    }, []);

    useEffect(() => {
        void refresh();

        const handleUnauthorized = () => {
            setUser(null);
            clearCachedUser();
            setStatus('unauthenticated');
        };

        const handleSystemOnline = () => {
            void refresh();
        };

        window.addEventListener(UNAUTHORIZED_EVENT, handleUnauthorized);
        window.addEventListener(SYSTEM_ONLINE_EVENT, handleSystemOnline);

        return () => {
            window.removeEventListener(UNAUTHORIZED_EVENT, handleUnauthorized);
            window.removeEventListener(SYSTEM_ONLINE_EVENT, handleSystemOnline);
        };
    }, [refresh]);

    const login = useCallback(async (credentials: LoginCredentials) => {
        const session = await loginRequest(credentials);

        setUser(session.user);
        writeCachedUser(session.user);
        setStatus('authenticated');

        return session;
    }, []);

    const logout = useCallback(async () => {
        try {
            await logoutRequest();
        } finally {
            setUser(null);
            clearCachedUser();
            setStatus('unauthenticated');
        }
    }, []);

    const value = useMemo<AuthContextValue>(() => ({
        user,
        status,
        isAdmin: isAdminRole(user?.role ?? ''),
        login,
        logout,
        refresh,
    }), [user, status, login, logout, refresh]);

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
    const context = useContext(AuthContext);

    if (!context) {
        throw new Error('useAuth harus dipakai di dalam AuthProvider.');
    }

    return context;
}
