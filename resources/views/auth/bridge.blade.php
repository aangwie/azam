<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Menyelesaikan login &middot; {{ config('app.name') }}</title>
    <style nonce="{{ Vite::cspNonce() }}">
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
            display: block; width: 100%; padding: 14px 18px; border: 0; border-radius: 13px;
            background: #dc2626; color: #fff; font-size: 15px; font-weight: 700;
            text-decoration: none; cursor: pointer; box-shadow: 0 8px 20px rgba(220, 38, 38, .28);
        }
        .btn:active { background: #b91c1c; }
        .hint {
            margin-top: 14px; padding: 11px 13px; border-radius: 11px;
            background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412;
            font-size: 12px; line-height: 1.55; text-align: left;
        }
        .status { margin-top: 14px; font-size: 12px; color: #a8a29e; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">A</div>
        @if (! empty($error))
            <h1>Login gagal</h1>
            <p>{{ $error }}</p>
            <a id="openApp" class="btn" href="{{ $deepLink }}"
               data-deep-link="{{ $deepLink }}" data-intent-link="{{ $intentLink }}">Kembali ke Aplikasi</a>
        @else
            <h1>Login berhasil</h1>
            <p>Kembali ke aplikasi Azam Tabungan untuk melanjutkan.</p>
            <a id="openApp" class="btn" href="{{ $deepLink }}"
               data-deep-link="{{ $deepLink }}" data-intent-link="{{ $intentLink }}">Buka Aplikasi</a>
        @endif

        <div class="hint" id="hint" hidden>
            Aplikasi tidak terbuka otomatis? Tekan tombol di atas, lalu pilih
            <strong>Azam Tabungan</strong> jika muncul pilihan.
        </div>

        <p class="status" id="status">&nbsp;</p>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const openApp = document.getElementById('openApp');
            const status = document.getElementById('status');
            const hint = document.getElementById('hint');

            const deepLink = openApp.dataset.deepLink;
            const intentLink = openApp.dataset.intentLink;

            // Chrome/Chromium mengabaikan navigasi otomatis ke skema kustom,
            // tetapi mengenali `intent://…#Intent;…;end` sehingga aplikasi
            // langsung diluncurkan. Browser lain memakai skema `azam://`.
            const ua = navigator.userAgent;
            const isChromium = /Chrome\/|CriOS\/|EdgA\/|SamsungBrowser\//.test(ua)
                && !/Firefox\/|FxiOS\//.test(ua);

            const target = isChromium && intentLink ? intentLink : deepLink;

            if (isChromium && intentLink) {
                openApp.href = intentLink;
            }

            const revealHint = () => {
                hint.hidden = false;
                status.textContent = 'Menunggu aplikasi terbuka…';
            };

            // Coba buka otomatis sekali. Pada banyak browser ini diblokir tanpa
            // interaksi pengguna, jadi tombol tetap disediakan sebagai jalur utama.
            const attempt = () => {
                status.textContent = 'Membuka aplikasi…';

                try {
                    window.location.href = target;
                } catch {
                    // Diabaikan: tombol di atas tetap bisa ditekan.
                }
            };

            window.setTimeout(attempt, 200);
            window.setTimeout(revealHint, 1500);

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
