import { useSystemStatus } from '../../hooks/useSystemStatus';
import type { SystemStatus } from '../../types';
import Icon from '../ui/Icon';
import Spinner from '../ui/Spinner';

interface BannerCopy {
    title: string;
    message: string;
    container: string;
    icon: string;
}

const COPY: Record<'database_unavailable' | 'server_unavailable' | 'offline', BannerCopy> = {
    database_unavailable: {
        title: 'Koneksi database terputus',
        message: 'Data terbaru belum dapat dimuat. Sesi Anda tetap aman dan e-Agenda akan mencoba menyambung kembali secara otomatis.',
        container: 'border-amber-200 bg-amber-50 text-amber-950',
        icon: 'text-amber-700',
    },
    server_unavailable: {
        title: 'Server e-Agenda tidak merespons',
        message: 'Kami tidak dapat menghubungi server. Periksa koneksi internet Anda, lalu coba lagi.',
        container: 'border-red-200 bg-red-50 text-red-900',
        icon: 'text-red-700',
    },
    offline: {
        title: 'Anda sedang offline',
        message: 'Periksa koneksi internet Anda. e-Agenda akan mencoba menyambung kembali secara otomatis.',
        container: 'border-slate-200 bg-slate-50 text-slate-800',
        icon: 'text-slate-600',
    },
};

export default function ConnectionBanner({ className = '' }: { className?: string }) {
    const { status, checking, checkNow } = useSystemStatus();

    if (status === 'online' || status === 'checking') {
        return null;
    }

    const copy = COPY[status as Exclude<SystemStatus, 'online' | 'checking'>];

    if (!copy) {
        return null;
    }

    return (
        <div className={`border-b px-4 py-3 sm:px-6 lg:px-8 ${copy.container} ${className}`} role="status">
            <div className="mx-auto flex w-full max-w-[1500px] flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-2.5">
                    <Icon className={`mt-0.5 shrink-0 ${copy.icon}`} name="alert" size={18} />
                    <div>
                        <p className="text-sm font-semibold">{copy.title}</p>
                        <p className="mt-0.5 text-xs leading-relaxed opacity-80">{copy.message}</p>
                    </div>
                </div>
                <button
                    className="inline-flex shrink-0 items-center justify-center gap-1.5 self-start rounded-lg border border-black/10 bg-white/60 px-3 py-1.5 text-xs font-semibold transition hover:bg-white sm:self-auto"
                    disabled={checking}
                    onClick={() => { void checkNow(); }}
                    type="button"
                >
                    {checking ? <Spinner className="h-3 w-3" /> : <Icon name="refresh" size={14} />}
                    {checking ? 'Memeriksa...' : 'Periksa lagi'}
                </button>
            </div>
        </div>
    );
}
