<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') &middot; {{ config('app.name') }}</title>

    <!-- Favicon: huruf A putih di atas latar gradasi merah-oranye -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#dc2626">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full bg-[#f7f6f3] font-sans text-slate-800 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        {{-- Branding panel --}}
        <section class="relative hidden overflow-hidden bg-gradient-to-br from-red-700 via-red-600 to-orange-500 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-orange-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute right-12 top-1/3 h-24 w-24 rounded-3xl border border-white/20 bg-white/10 backdrop-blur-sm"></div>

            <div class="relative flex items-center gap-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                </div>
                <div>
                    <p class="text-lg font-extrabold tracking-tight">{{ config('app.name') }}</p>
                    <p class="text-xs text-white/70">Catatan keuangan tabungan</p>
                </div>
            </div>

            <div class="relative max-w-md">
                <p class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider ring-1 ring-white/20">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Simpel &amp; aman
                </p>
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight xl:text-[42px]">
                    Kelola tabungan dengan rapi, tenang, dan transparan.
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-white/75">
                    Catat setiap tabungan masuk dan keluar, pantau saldo terkini, dan kelola aplikasi langsung dari satu tempat.
                </p>

                <div class="mt-8 space-y-3">
                    <div class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-400/20 text-emerald-200">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        </span>
                        <span class="text-sm font-semibold">Catat pemasukan &amp; pengambilan tabungan</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-orange-300/20 text-orange-200">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
                        </span>
                        <span class="text-sm font-semibold">Ringkasan saldo secara real-time</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/20 text-white">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                        </span>
                        <span class="text-sm font-semibold">Perbarui aplikasi langsung dari GitHub</span>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-white/50">&copy; {{ now()->year }} {{ config('app.name') }}. Semua hak dilindungi.</p>
        </section>

        {{-- Form panel --}}
        <section class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                @yield('content')

                <p class="mt-6 text-center text-xs text-slate-400">
                    &copy; {{ now()->year }} {{ config('app.name') }} &middot; Semua hak dilindungi.
                </p>
            </div>
        </section>
    </main>

    @stack('scripts')
</body>
</html>
