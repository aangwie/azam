@extends('layouts.guest')

@section('title', 'Sesi Berakhir')

@section('content')
    <div class="card p-6 text-center sm:p-8">
        <div class="mx-auto mb-5 grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-red-600 to-orange-500 text-white shadow-lg shadow-red-500/30">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Sesi Anda telah berakhir</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Halaman ini terlalu lama dibiarkan terbuka atau sesi Anda sudah kedaluwarsa.
            Silakan kembali ke halaman sebelumnya dan kirim ulang formulir Anda.
        </p>

        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="{{ url()->previous() }}" class="btn btn-primary">Kembali</a>
            <a href="{{ route('dashboard') }}" class="btn btn-soft">Ke Dashboard</a>
        </div>

        <p class="mt-5 text-[11px] leading-relaxed text-slate-400">
            Tips: hindari membuka formulir yang sama di beberapa tab sekaligus, dan jangan
            biarkan halaman terbuka lebih dari {{ config('session.lifetime') }} menit.
        </p>
    </div>
@endsection
