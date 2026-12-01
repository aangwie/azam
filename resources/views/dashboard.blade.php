@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan tabungan Anda hari ini.')

@section('content')
    @php
        $pemasukan = $totalMasuk;
        $pengeluaran = $totalKeluar;
        $totalArus = $pemasukan + $pengeluaran;
        $persenMasuk = $totalArus > 0 ? (int) round($pemasukan / $totalArus * 100) : 0;
        $persenKeluar = $totalArus > 0 ? 100 - $persenMasuk : 0;
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Halo, {{ auth()->user()->name }} 👋</h2>
            <p class="mt-1 text-sm text-slate-500">Berikut ringkasan tabungan masuk dan keluar Anda.</p>
        </div>
        <a href="{{ route('transactions.index') }}" class="btn btn-primary w-full sm:w-auto">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Catat Transaksi
        </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {{-- Nominal terakhir diinput (debet / masuk) --}}
        <div class="card relative overflow-hidden p-5 sm:p-6">
            <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-emerald-50"></div>
            <div class="relative flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Nominal Terakhir Diinput</p>
                    <p class="mt-2.5 truncate text-[26px] font-extrabold tracking-tight text-slate-900">@rupiah($lastDebet?->nominal ?? 0)</p>
                </div>
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75" /></svg>
                </span>
            </div>
            <div class="relative mt-4 flex items-center gap-2 border-t border-dashed border-slate-100 pt-3 text-xs text-slate-500">
                @if ($lastDebet)
                    <span class="badge bg-emerald-50 text-emerald-700">Masuk</span>
                    <span class="font-semibold text-slate-600">{{ $lastDebet->tanggal->translatedFormat('d M Y') }}</span>
                    <span class="truncate text-slate-400">&middot; {{ $lastDebet->keterangan ?: 'Tanpa keterangan' }}</span>
                @else
                    <span class="text-slate-400">Belum ada tabungan masuk yang dicatat.</span>
                @endif
            </div>
        </div>

        {{-- Nominal terakhir diambil (kredit / keluar) --}}
        <div class="card relative overflow-hidden p-5 sm:p-6">
            <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-orange-50"></div>
            <div class="relative flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Nominal Terakhir Diambil</p>
                    <p class="mt-2.5 truncate text-[26px] font-extrabold tracking-tight text-slate-900">@rupiah($lastKredit?->nominal ?? 0)</p>
                </div>
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-orange-50 text-orange-500 ring-1 ring-orange-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l6.75 6.75M12 4.5L5.25 11.25" /></svg>
                </span>
            </div>
            <div class="relative mt-4 flex items-center gap-2 border-t border-dashed border-slate-100 pt-3 text-xs text-slate-500">
                @if ($lastKredit)
                    <span class="badge bg-orange-50 text-orange-700">Diambil</span>
                    <span class="font-semibold text-slate-600">{{ $lastKredit->tanggal->translatedFormat('d M Y') }}</span>
                    <span class="truncate text-slate-400">&middot; {{ $lastKredit->keterangan ?: 'Tanpa keterangan' }}</span>
                @else
                    <span class="text-slate-400">Belum ada tabungan yang diambil.</span>
                @endif
            </div>
        </div>

        {{-- Total saldo --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-red-600 via-red-500 to-orange-500 p-5 text-white shadow-xl shadow-red-500/25 sm:p-6 sm:col-span-2 xl:col-span-1">
            <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/15 blur-xl"></div>
            <div class="pointer-events-none absolute -bottom-12 -left-8 h-32 w-32 rounded-full bg-orange-300/30 blur-xl"></div>
            <div class="relative flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-white/75">Total Saldo Sekarang</p>
                    <p class="mt-2.5 truncate text-[28px] font-extrabold tracking-tight">{{ $saldo < 0 ? '-' : '' }}Rp {{ number_format(abs($saldo), 0, ',', '.') }}</p>
                </div>
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" /></svg>
                </span>
            </div>
            <div class="relative mt-4 grid grid-cols-2 gap-2 border-t border-white/20 pt-3 text-[11px]">
                <div>
                    <p class="text-white/65">Total masuk</p>
                    <p class="mt-0.5 font-bold">@rupiah($totalMasuk)</p>
                </div>
                <div>
                    <p class="text-white/65">Total diambil</p>
                    <p class="mt-0.5 font-bold">@rupiah($totalKeluar)</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Transaksi terbaru --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Transaksi Terbaru</h3>
                    <p class="text-xs text-slate-400">5 catatan terakhir yang tersimpan.</p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-red-600 hover:text-red-700">Lihat semua</a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-50 text-slate-300">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                    </span>
                    <p class="mt-3 text-sm font-bold text-slate-700">Belum ada transaksi</p>
                    <p class="mt-1 max-w-xs text-xs text-slate-400">Mulai catat tabungan pertama Anda melalui menu Pencatatan.</p>
                    <a href="{{ route('transactions.index') }}" class="mt-4 btn btn-primary h-10 px-4 text-xs">Catat sekarang</a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-orange-50/60 text-[10px] font-extrabold uppercase tracking-wider text-orange-800">
                                <th class="px-5 py-3 sm:px-6">Tanggal</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="hidden px-5 py-3 sm:table-cell sm:px-6">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach ($recentTransactions as $transaction)
                                <tr class="transition hover:bg-orange-50/40">
                                    <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-600 sm:px-6">{{ $transaction->tanggal->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3.5">
                                        @if ($transaction->isDebet())
                                            <span class="badge bg-emerald-50 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Debet</span>
                                        @else
                                            <span class="badge bg-orange-50 text-orange-700"><span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>Kredit</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-extrabold {{ $transaction->isDebet() ? 'text-emerald-600' : 'text-orange-600' }}">
                                        {{ $transaction->isDebet() ? '+' : '-' }} @rupiah($transaction->nominal)
                                    </td>
                                    <td class="hidden max-w-[220px] truncate px-5 py-3.5 text-xs text-slate-400 sm:table-cell sm:px-6">{{ $transaction->keterangan ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Ringkasan arus tabungan --}}
        <div class="card p-5 sm:p-6">
            <h3 class="text-sm font-extrabold text-slate-900">Ringkasan Arus Tabungan</h3>
            <p class="mt-0.5 text-xs text-slate-400">Perbandingan total masuk dan keluar.</p>

            <div class="mt-6 space-y-4">
                <div>
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-600"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Tabungan masuk</span>
                        <span class="text-emerald-600">@rupiah($totalMasuk)</span>
                    </div>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-emerald-400" style="width: {{ $persenMasuk }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-600"><span class="h-2 w-2 rounded-full bg-orange-500"></span>Tabungan diambil</span>
                        <span class="text-orange-600">@rupiah($totalKeluar)</span>
                    </div>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-orange-400 to-red-400" style="width: {{ $persenKeluar }}%"></div>
                    </div>
                </div>
            </div>

            <div class="mt-6 space-y-3 border-t border-dashed border-slate-100 pt-5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400">Jumlah transaksi</span>
                    <span class="font-extrabold text-slate-700">{{ number_format($totalTransaksi, 0, ',', '.') }} catatan</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400">Saldo saat ini</span>
                    <span class="font-extrabold {{ $saldo < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $saldo < 0 ? '-' : '' }}Rp {{ number_format(abs($saldo), 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="mt-5 rounded-xl bg-slate-50 p-3.5 text-[11px] leading-relaxed text-slate-500">
                <span class="font-bold text-slate-600">Debet</span> berarti tabungan masuk, sedangkan
                <span class="font-bold text-slate-600">Kredit</span> berarti tabungan keluar/diambil.
            </div>
        </div>
    </div>
@endsection
