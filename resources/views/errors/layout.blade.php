<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Terjadi Kesalahan') - {{ config('app.name') }}</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Urbanist, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        * {
            box-sizing: border-box;
        }

        body {
            align-items: center;
            background: #f7f8fa;
            color: #1f2937;
            display: flex;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 24px;
        }

        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 12px 40px rgba(15, 23, 42, 0.08);
            max-width: 520px;
            padding: 40px 32px;
            text-align: center;
            width: 100%;
        }

        .logo {
            height: 64px;
            margin-bottom: 20px;
            object-fit: contain;
            width: 64px;
        }

        .code {
            color: #9ca3af;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.12em;
            margin: 0 0 8px;
            text-transform: uppercase;
        }

        h1 {
            font-size: 26px;
            line-height: 1.3;
            margin: 0 0 10px;
        }

        p {
            color: #6b7280;
            font-size: 15px;
            line-height: 1.65;
            margin: 0;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-top: 24px;
        }

        .actions a {
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 18px;
            text-decoration: none;
        }

        .actions a:first-child {
            background: #0f766e;
            color: #ffffff;
        }

        .actions a:last-child {
            border: 1px solid #d1d5db;
            color: #374151;
        }
    </style>
</head>
<body>
    <main class="card">
        <img src="/assets/image/brand/logo-upy.png" alt="Logo {{ config('app.name') }}" class="logo">
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="/">Kembali ke Beranda</a>
            <a href="/login">Masuk</a>
        </div>
    </main>
</body>
</html>
