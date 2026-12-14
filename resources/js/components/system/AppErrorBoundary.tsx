import { Component } from 'react';
import type { ErrorInfo, ReactNode } from 'react';
import Icon from '../ui/Icon';

interface AppErrorBoundaryProps {
    children: ReactNode;
}

interface AppErrorBoundaryState {
    hasError: boolean;
}

export default class AppErrorBoundary extends Component<AppErrorBoundaryProps, AppErrorBoundaryState> {
    state: AppErrorBoundaryState = { hasError: false };

    static getDerivedStateFromError(): AppErrorBoundaryState {
        return { hasError: true };
    }

    componentDidCatch(error: Error, info: ErrorInfo): void {
        console.error('Kesalahan antarmuka e-Agenda:', error, info.componentStack);
    }

    render() {
        if (this.state.hasError) {
            return (
                <div className="flex min-h-screen flex-col items-center justify-center bg-canvas px-5 py-12 text-center">
                    <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 text-red-700">
                        <Icon name="alert" size={30} />
                    </div>
                    <h1 className="mt-5 text-2xl font-semibold tracking-tight text-ink">Antarmuka gagal dimuat</h1>
                    <p className="mt-2.5 max-w-md text-sm leading-relaxed text-slate-500">
                        Terjadi kendala saat menampilkan halaman. Data yang sudah tersimpan tidak terpengaruh.
                        Muat ulang e-Agenda untuk mencoba lagi.
                    </p>
                    <button
                        className="mt-7 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-950"
                        onClick={() => window.location.reload()}
                        type="button"
                    >
                        <Icon name="refresh" size={17} />
                        Muat ulang e-Agenda
                    </button>
                </div>
            );
        }

        return this.props.children;
    }
}
