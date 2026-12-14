import { useState } from 'react';
import { useAuth } from '../../hooks/useAuth';
import { useSystemStatus } from '../../hooks/useSystemStatus';
import Icon from '../ui/Icon';
import Spinner from '../ui/Spinner';

interface SystemUnavailablePageProps {
    mode?: 'session' | 'login';
}

export default function SystemUnavailablePage({ mode = 'session' }: SystemUnavailablePageProps) {
    const { refresh } = useAuth();
    const { status, detail, checking, checkNow } = useSystemStatus();
    const [retrying, setRetrying] = useState(false);

    const isDatabase = status === 'database_unavailable';

    const handleRetry = async () => {
        setRetrying(true);

        try {
            await Promise.all([checkNow(), refresh()]);
        } finally {
            setRetrying(false);
        }
    };
    const title = mode === 'login'
        ? 'Layanan belum dapat diakses'
        : 'Sesi Anda belum dapat diverifikasi';
    const description = mode === 'login'
        ? 'Halaman login memerlukan koneksi ke server e-Agenda. Periksa koneksi internet Anda, lalu coba lagi.'
        : 'Data akun tersimpan di perangkat ini, tetapi server sedang tidak dapat dihubungi. Kami tidak mengarahkan Anda ke halaman login agar sesi Anda tidak terputus.';

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-canvas px-5 py-12 text-center">
            <div className={`flex h-16 w-16 items-center justify-center rounded-2xl ${isDatabase ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700'}`}>
                <Icon name="alert" size={30} />
            </div>
            <span className={`mt-5 inline-flex items-center gap-2 rounded-full px-3 py-1 text-[11px] font-semibold ${isDatabase ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800'}`}>
                <span className={`h-1.5 w-1.5 rounded-full ${isDatabase ? 'bg-amber-500' : 'bg-red-500'}`} />
                {isDatabase ? 'DATABASE TIDAK TERSEDIA' : 'SERVER TIDAK MERESPONS'}
            </span>
            <h1 className="mt-4 max-w-lg text-2xl font-semibold tracking-tight text-ink">{title}</h1>
            <p className="mt-2.5 max-w-md text-sm leading-relaxed text-slate-500">{description}</p>

            <button
                className="mt-7 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-950 disabled:cursor-not-allowed disabled:opacity-70"
                disabled={checking || retrying}
                onClick={() => { void handleRetry(); }}
                type="button"
            >
                {checking || retrying ? <Spinner /> : <Icon name="refresh" size={17} />}
                {checking || retrying ? 'Memeriksa koneksi...' : 'Coba sambungkan lagi'}
            </button>

            {detail?.code ? (
                <p className="mt-4 text-[11px] text-slate-400">
                    Kode status: {detail.code}{detail.status ? ` (${detail.status})` : ''}
                </p>
            ) : null}
        </div>
    );
}
