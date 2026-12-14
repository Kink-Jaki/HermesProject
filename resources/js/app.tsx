import AppErrorBoundary from './components/system/AppErrorBoundary';
import { AuthProvider } from './context/AuthContext';
import { SystemStatusProvider } from './context/SystemStatusContext';
import AppRoutes from './pages/AppRoutes';
import { RouterProvider } from './router/RouterContext';

export default function App() {
    return (
        <AppErrorBoundary>
            <AuthProvider>
                <SystemStatusProvider>
                    <RouterProvider>
                        <AppRoutes />
                    </RouterProvider>
                </SystemStatusProvider>
            </AuthProvider>
        </AppErrorBoundary>
    );
}
