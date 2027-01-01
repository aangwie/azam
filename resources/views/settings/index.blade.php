@extends('layouts.app')

@section('title', 'Pengaturan')
@section('subtitle', 'Kelola pembaruan aplikasi dan pemeliharaan sistem.')

@section('content')
    @if (session('tool_result'))
        @php($result = session('tool_result'))
        <div class="mb-6 overflow-hidden rounded-2xl border {{ ($result['status'] ?? 'error') === 'success' ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }} shadow-sm">
            <div class="flex items-center gap-2.5 border-b {{ ($result['status'] ?? 'error') === 'success' ? 'border-emerald-200/70' : 'border-red-200/70' }} px-4 py-3 sm:px-5">
                @if (($result['status'] ?? 'error') === 'success')
                    <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <h3 class="text-sm font-extrabold text-emerald-800">{{ $result['title'] ?? 'Berhasil' }}</h3>
                @else
                    <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                    <h3 class="text-sm font-extrabold text-red-800">{{ $result['title'] ?? 'Gagal' }}</h3>
                @endif
            </div>
            <pre class="max-h-72 overflow-auto whitespace-pre-wrap break-words px-4 py-3 font-mono text-xs leading-relaxed {{ ($result['status'] ?? 'error') === 'success' ? 'text-emerald-800' : 'text-red-800' }} sm:px-5">{{ $result['output'] ?? '' }}</pre>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Update via GitHub --}}
            <div class="card">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-900 text-white">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56v-2.17c-3.2.7-3.88-1.36-3.88-1.36-.53-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11 11 0 015.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.7 5.39-5.26 5.68.41.35.78 1.05.78 2.12v3.14c0 .31.21.68.8.56A11.5 11.5 0 0023.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Update Aplikasi via GitHub</h2>
                        <p class="text-xs text-slate-400">Tarik versi terbaru aplikasi dengan perintah <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px]">git pull</code>.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.save') }}" class="space-y-4 p-5 sm:p-6">
                    @csrf

                    <div>
                        <label for="github_token" class="form-label">Personal Access Token GitHub @unless ($hasToken)<span class="text-red-500">*</span>@endunless</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-slate-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" /></svg>
                            </span>
                            <input id="github_token" name="github_token" type="password" autocomplete="off" spellcheck="false" placeholder="github_pat_xxxxxxxxxxx" class="form-input px-11 font-mono text-xs">
                            <button type="button" id="toggleToken" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 transition hover:text-red-500" aria-label="Tampilkan token">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </button>
                        </div>
                        @if ($hasToken)
                            <p class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-emerald-600">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Token sudah tersimpan (terenkripsi). Biarkan kosong jika tidak ingin mengubahnya.
                            </p>
                        @else
                            <p class="mt-1.5 text-[11px] text-slate-400">Format wajib: <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[10px] text-slate-500">github_pat_xxxxxxxxxxx</code>. Token disimpan terenkripsi.</p>
                        @endif
                    </div>

                    @if ($detectedRepo)
                        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-[11px] leading-relaxed text-emerald-800">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <p>Repository terdeteksi otomatis: <span class="font-mono font-bold">{{ $detectedRepo }}</span> pada branch <span class="font-mono font-bold">{{ $detectedBranch ?: 'main' }}</span>. Anda cukup mengisi token GitHub.</p>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="github_repo" class="form-label">Repository GitHub</label>
                            <input id="github_repo" name="github_repo" type="text" value="{{ old('github_repo', $repo) }}" placeholder="{{ $detectedRepo ?: 'pemilik/repository' }}" class="form-input">
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                @if ($detectedRepo)
                                    Terisi otomatis dari remote Git. Ubah hanya jika ingin memakai repository lain.
                                @else
                                    Contoh: <span class="font-mono text-[10px] text-slate-500">aangwie/azam</span>
                                @endif
                            </p>
                        </div>
                        <div>
                            <label for="github_branch" class="form-label">Branch</label>
                            <input id="github_branch" name="github_branch" type="text" value="{{ old('github_branch', $branch) }}" placeholder="{{ $detectedBranch ?: 'main' }}" class="form-input">
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                @if ($detectedBranch)
                                    Terdeteksi dari branch aktif <span class="font-mono text-[10px] text-slate-500">{{ $detectedBranch }}</span>.
                                @else
                                    Branch yang akan di-pull, default <span class="font-mono text-[10px] text-slate-500">main</span>.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-secondary">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3" /></svg>
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>

                <div class="border-t border-slate-100 bg-slate-50/60 p-5 sm:p-6">
                    @if (! $isGitRepository)
                        <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-orange-200 bg-orange-50 px-3.5 py-3 text-[11px] leading-relaxed text-orange-800">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-orange-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                            <p>Folder aplikasi ini belum terdeteksi sebagai repository Git. Agar fitur <span class="font-bold">git pull</span> berfungsi, deploy aplikasi dengan cara <span class="font-bold">git clone</span> dari repository GitHub Anda.</p>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-extrabold text-slate-700">Jalankan pembaruan sekarang</p>
                            <p class="text-[11px] text-slate-400">Token tersimpan dan repository terdeteksi otomatis dari Git. Klik untuk menarik versi terbaru.</p>
                        </div>
                        <form method="POST" action="{{ route('settings.update') }}" data-confirm="Jalankan git pull untuk memperbarui aplikasi sekarang?">
                            @csrf
                            <button type="submit" class="btn btn-primary w-full sm:w-auto">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                                Update Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Pemeliharaan --}}
            <div class="card">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z" /></svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Pemeliharaan Sistem</h2>
                        <p class="text-xs text-slate-400">Jalankan migrasi database atau bersihkan cache aplikasi.</p>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-100">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" /></svg>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-slate-800">Migrasi Database</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-400">Terapkan perubahan struktur tabel terbaru.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('settings.migrate') }}" class="mt-4" data-confirm="Jalankan migrasi database sekarang?">
                            @csrf
                            <button type="submit" class="btn btn-secondary h-10 w-full text-xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 010 1.972l-11.54 6.347a1.125 1.125 0 01-1.667-.986V5.653z" /></svg>
                                Jalankan Migrasi
                            </button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-orange-50 text-orange-600 ring-1 ring-orange-100">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" /></svg>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-slate-800">Clear Cache</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-400">Bersihkan cache konfigurasi, rute, dan tampilan.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('settings.clear-cache') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn btn-secondary h-10 w-full text-xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                Bersihkan Cache
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Info aplikasi --}}
        <div class="space-y-6">
            <div class="card p-5 sm:p-6">
                <h2 class="text-sm font-extrabold text-slate-900">Informasi Aplikasi</h2>
                <p class="mt-0.5 text-xs text-slate-400">Detail lingkungan aplikasi saat ini.</p>

                <dl class="mt-5 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-400">Nama aplikasi</dt>
                        <dd class="text-right font-bold text-slate-700">{{ config('app.name') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-400">Versi Laravel</dt>
                        <dd class="font-bold text-slate-700">{{ app()->version() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-400">Versi PHP</dt>
                        <dd class="font-bold text-slate-700">{{ PHP_VERSION }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-400">Lingkungan</dt>
                        <dd><span class="badge {{ app()->environment('production') ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700' }}">{{ app()->environment() }}</span></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-slate-400">Repository Git</dt>
                        <dd class="text-right">
                            @if ($isGitRepository)
                                <span class="badge bg-emerald-50 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aktif</span>
                                @if ($detectedRepo)
                                    <span class="mt-1 block break-all font-mono text-[10px] text-slate-500">{{ $detectedRepo }}</span>
                                @endif
                            @else
                                <span class="badge bg-red-50 text-red-700"><span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Tidak terdeteksi</span>
                            @endif
                        </dd>
                    </div>
                    @if ($detectedBranch)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-400">Branch aktif</dt>
                            <dd class="font-mono text-[11px] font-bold text-slate-700">{{ $detectedBranch }}</dd>
                        </div>
                    @endif
                    @if ($lastCommit)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-slate-400">Commit terakhir</dt>
                            <dd class="text-right">
                                <span class="font-mono text-[11px] font-bold text-slate-700">{{ $lastCommit['hash'] }}</span>
                                <span class="mt-0.5 block max-w-[11rem] truncate text-[10px] text-slate-400" title="{{ $lastCommit['subject'] }}">{{ $lastCommit['subject'] }} · {{ $lastCommit['date'] }}</span>
                            </dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-400">Zona waktu</dt>
                        <dd class="text-right font-bold text-slate-700">{{ config('app.timezone') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-orange-200 bg-orange-50/70 p-5 text-orange-900">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 text-orange-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <p class="text-xs font-extrabold">Tips keamanan</p>
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-orange-800/80">
                    Gunakan token GitHub dengan hak akses seminimal mungkin (hanya read access ke repository). Segera ganti token jika tidak sengaja terbagikan.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const token = document.getElementById('github_token');
            const toggle = document.getElementById('toggleToken');

            toggle?.addEventListener('click', () => {
                if (! token) {
                    return;
                }

                token.type = token.type === 'password' ? 'text' : 'password';
            });
        })();
    </script>
@endpush
