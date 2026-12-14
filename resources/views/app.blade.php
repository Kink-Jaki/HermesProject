<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>e-Agenda — Sistem Persuratan Digital</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/monochrome.css') }}">
    @viteReactRefresh
    @vite(['resources/js/main.jsx'])

    <style>
        #app-splash {
            align-items: center;
            background: radial-gradient(circle at top, #e8f3ee 0, #f7f9f8 46%);
            color: #0f172a;
            display: flex;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            inset: 0;
            justify-content: center;
            padding: 1.5rem;
            position: fixed;
            text-align: center;
            z-index: 9999;
        }

        #app-splash .ea-boot-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            box-shadow: 0 24px 60px rgb(15 81 50 / 10%);
            max-width: 24rem;
            padding: 2rem;
            width: 100%;
        }

        #app-splash .ea-boot-mark {
            align-items: center;
            background: #0f5132;
            border-radius: 1rem;
            color: #ffffff;
            display: inline-flex;
            font-family: "Space Grotesk", Inter, sans-serif;
            font-size: 1rem;
            font-weight: 700;
            height: 3.5rem;
            justify-content: center;
            letter-spacing: -0.02em;
            width: 3.5rem;
        }

        #app-splash .ea-boot-title {
            font-size: 1rem;
            font-weight: 600;
            margin: 1.1rem 0 0;
        }

        #app-splash .ea-boot-text {
            color: #64748b;
            font-size: 0.85rem;
            line-height: 1.6;
            margin: 0.45rem 0 0;
        }

        #app-splash .ea-boot-bar {
            background: #e8f3ee;
            border-radius: 999px;
            height: 0.35rem;
            margin: 1.4rem auto 0;
            max-width: 12rem;
            overflow: hidden;
        }

        #app-splash .ea-boot-bar span {
            animation: ea-boot-progress 1.4s ease-in-out infinite;
            background: #0f5132;
            border-radius: inherit;
            display: block;
            height: 100%;
            width: 45%;
        }

        #app-splash .ea-boot-slow {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            bottom: 1.5rem;
            box-shadow: 0 12px 30px rgb(15 23 42 / 8%);
            left: 1.5rem;
            max-width: 24rem;
            padding: 1rem 1.15rem;
            position: absolute;
            right: 1.5rem;
            text-align: left;
        }

        #app-splash .ea-boot-slow[hidden] {
            display: none !important;
        }

        #app-splash .ea-boot-slow .ea-boot-title {
            margin: 0;
        }

        #app-splash .ea-boot-slow button {
            background: #0f5132;
            border: 0;
            border-radius: 0.6rem;
            color: #ffffff;
            cursor: pointer;
            font: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.75rem;
            padding: 0.55rem 0.85rem;
        }

        #app-splash .ea-boot-noscript {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 0.75rem;
            color: #78350f;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-top: 1rem;
            padding: 0.85rem 1rem;
        }

        @keyframes ea-boot-progress {
            0% {
                transform: translateX(-110%);
            }
            50% {
                transform: translateX(120%);
            }
            100% {
                transform: translateX(240%);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #app-splash .ea-boot-bar span {
                animation: none;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div id="app">
        <div id="app-splash" role="status" aria-live="polite">
            <div class="ea-boot-card">
                <div class="ea-boot-mark" aria-hidden="true">eA</div>
                <p class="ea-boot-title">Menyiapkan e-Agenda</p>
                <p class="ea-boot-text">Menghubungkan ruang kerja persuratan Anda...</p>
                <div class="ea-boot-bar" aria-hidden="true"><span></span></div>
                <noscript>
                    <p class="ea-boot-noscript">
                        JavaScript wajib diaktifkan untuk menggunakan e-Agenda. Aktifkan JavaScript
                        di pengaturan peramban, lalu muat ulang halaman ini.
                    </p>
                </noscript>
            </div>

            <div class="ea-boot-slow" hidden>
                <p class="ea-boot-title">e-Agenda membutuhkan waktu lebih lama</p>
                <p class="ea-boot-text">
                    Server mungkin sedang sibuk atau koneksi Anda terputus. Periksa koneksi internet
                    Anda, lalu muat ulang halaman.
                </p>
                <button onclick="window.location.reload()" type="button">Muat ulang</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var app = document.getElementById('app');
            var splash = document.getElementById('app-splash');

            if (!app || !splash) {
                return;
            }

            var slowNotice = splash.querySelector('.ea-boot-slow');
            var slowTimer = window.setTimeout(function () {
                if (slowNotice) {
                    slowNotice.hidden = false;
                }
            }, 10000);

            var observer = new MutationObserver(function () {
                var hasAppContent = Array.prototype.some.call(app.children, function (child) {
                    return child.id !== 'app-splash';
                });

                if (hasAppContent || !document.getElementById('app-splash')) {
                    window.clearTimeout(slowTimer);
                    observer.disconnect();

                    if (splash.parentNode) {
                        splash.parentNode.removeChild(splash);
                    }
                }
            });

            observer.observe(app, { childList: true });
        })();
    </script>
</body>
</html>
