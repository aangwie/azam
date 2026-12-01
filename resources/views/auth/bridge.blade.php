<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Menyelesaikan login &middot; {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #dc2626 0%, #ea580c 100%);
            color: #fff; padding: 24px;
        }
        .card {
            width: 100%; max-width: 380px; background: #fff; color: #1c1917;
            border-radius: 22px; padding: 30px 26px; text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .28);
        }
        .logo {
            width: 60px; height: 60px; margin: 0 auto 18px; border-radius: 18px;
            display: grid; place-items: center;
            background: linear-gradient(135deg, #dc2626 0%, #f97316 100%);
            color: #fff; font-weight: 800; font-size: 26px;
            box-shadow: 0 10px 24px rgba(220, 38, 38, .35);
        }
        h1 { font-size: 18px; margin: 0 0 8px; letter-spacing: -.2px; }
        p { font-size: 13px; line-height: 1.6; color: #57534e; margin: 0 0 20px; }
        .btn {
            display: block; width: 100%; padding: 13px 18px; border: 0; border-radius: 13px;
            background: #dc2626; color: #fff; font-size: 14px; font-weight: 700;
            text-decoration: none; cursor: pointer;
        }
        .btn:active { background: #b91c1c; }
        .status { margin-top: 16px; font-size: 12px; color: #a8a29e; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">A</div>
        @if (! empty($error))
            <h1>Login gagal</h1>
            <p>{{ $error }}</p>
            <a id="openApp" class="btn" href="{{ $deepLink }}">Kembali ke Aplikasi</a>
        @else
            <h1>Login berhasil</h1>
            <p>Kembali ke aplikasi Azam Tabungan untuk melanjutkan. Jika tidak kembali otomatis, tekan tombol di bawah.</p>
            <a id="openApp" class="btn" href="{{ $deepLink }}">Buka Aplikasi</a>
        @endif
        <p class="status" id="status">&nbsp;</p>
    </div>

    <script>
        (() => {
            const deepLink = @json($deepLink);
            const openApp = document.getElementById('openApp');
            const status = document.getElementById('status');

            // Picu deep link segera; pengguna sudah berinteraksi dengan Google
            // sehingga browser mengizinkan navigasi ini.
            window.location.href = deepLink;

            // Jika tetap di halaman ini berarti deep link tidak terbuka otomatis.
            window.setTimeout(() => {
                status.textContent = 'Menunggu aplikasi terbuka… Tekan "Buka Aplikasi" bila perlu.';
            }, 1200);

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    status.textContent = 'Membuka aplikasi…';
                }
            });

            openApp.addEventListener('click', () => {
                status.textContent = 'Membuka aplikasi…';
            });
        })();
    </script>
</body>
</html>
