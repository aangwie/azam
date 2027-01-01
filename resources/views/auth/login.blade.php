@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="mb-8 flex items-center gap-3 lg:hidden">
        <div class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-red-600 via-red-500 to-orange-500 text-white shadow-lg shadow-red-500/30">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
            </svg>
        </div>
        <div>
            <p class="text-base font-extrabold tracking-tight text-slate-900">{{ config('app.name') }}</p>
            <p class="text-[11px] text-slate-400">Catatan keuangan tabungan</p>
        </div>
    </div>

    <div class="card p-6 sm:p-8">
        <div class="mb-6">
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Masuk ke akun</h2>
            <p class="mt-1.5 text-sm text-slate-500">Gunakan username dan password, atau lanjutkan dengan Google.</p>
        </div>

        @if (session('error'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        @if (session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="username" class="form-label">Username</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-slate-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>
                    </span>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="Masukkan username" class="form-input pl-11">
                </div>
            </div>

            <div>
                <label for="password" class="form-label">Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-slate-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
                    </span>
                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password" class="form-input px-11">
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 transition hover:text-red-500" aria-label="Tampilkan password">
                        <svg id="eyeOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <svg id="eyeClosed" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" /></svg>
                    </button>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-500">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500/30" {{ old('remember') ? 'checked' : '' }}>
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn btn-primary w-full">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                Masuk
            </button>
        </form>

        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-slate-200"></span>
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">atau</span>
            <span class="h-px flex-1 bg-slate-200"></span>
        </div>

        <a href="{{ route('auth.google') }}" class="flex h-11 w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0012 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09a6.6 6.6 0 010-4.18V7.07H2.18a11 11 0 000 9.86l3.66-2.84z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 002.18 7.07l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/>
            </svg>
            Masuk dengan Google
        </a>

        @if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret')))
            <p class="mt-6 text-center text-[11px] leading-relaxed text-slate-400">
                Login Google belum dikonfigurasi. Lengkapi <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-slate-500">GOOGLE_CLIENT_ID</code> dan <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-slate-500">GOOGLE_CLIENT_SECRET</code> pada file <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-slate-500">.env</code>.
            </p>
        @endif
    </div>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const password = document.getElementById('password');
            const toggle = document.getElementById('togglePassword');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');

            toggle?.addEventListener('click', () => {
                const isHidden = password?.type === 'password';

                if (password) {
                    password.type = isHidden ? 'text' : 'password';
                }

                eyeOpen?.classList.toggle('hidden', isHidden);
                eyeClosed?.classList.toggle('hidden', ! isHidden);
                toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        })();
    </script>
@endpush
