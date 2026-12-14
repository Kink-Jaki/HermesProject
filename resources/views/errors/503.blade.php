<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layanan sementara tidak tersedia — e-Agenda</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f7f9f8;
            color: #0f172a;
        }

        * {
            box-sizing: border-box;
        }

        body {
            align-items: center;
            background: radial-gradient(circle at top, #e8f3ee 0, #f7f9f8 44%);
            display: flex;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 1.5rem;
        }

        main {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            box-shadow: 0 24px 60px rgb(15 81 50 / 10%);
            max-width: 32rem;
            padding: 2rem;
            text-align: center;
            width: 100%;
        }

        .mark {
            align-items: center;
            background: #0f5132;
            border-radius: 1rem;
            color: #ffffff;
            display: inline-flex;
            height: 3.25rem;
            justify-content: center;
            width: 3.25rem;
        }

        h1 {
            font-size: 1.5rem;
            letter-spacing: -0.02em;
            margin: 1.25rem 0 0;
        }

        p {
            color: #64748b;
            font-size: 0.925rem;
            line-height: 1.65;
            margin: 0.75rem 0 0;
        }

        a {
            background: #0f5132;
            border-radius: 0.75rem;
            color: #ffffff;
            display: inline-flex;
            font-size: 0.875rem;
            font-weight: 600;
            justify-content: center;
            margin-top: 1.5rem;
            padding: 0.8rem 1.2rem;
            text-decoration: none;
        }

        a:hover {
            background: #0b3d26;
        }

        small {
            color: #94a3b8;
            display: block;
            font-size: 0.75rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <main>
        <span class="mark" aria-hidden="true">eA</span>
        <h1>Layanan sementara tidak tersedia</h1>
        <p>
            e-Agenda tidak dapat menghubungi database saat ini. Data terbaru belum dapat dimuat,
            tetapi tidak ada data yang hilang. Silakan coba lagi beberapa saat lagi.
        </p>
        <a href="{{ url('/') }}">Muat ulang e-Agenda</a>
        <small>Kode status: 503 · Database tidak tersedia</small>
    </main>
</body>
</html>
