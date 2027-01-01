@extends('layouts.app')

@section('title', 'Pencatatan')
@section('subtitle', 'Catat tabungan masuk (debet) dan keluar (kredit).')

@section('content')
    {{-- Ringkasan singkat --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Masuk</p>
                <p class="truncate text-base font-extrabold text-slate-900">@rupiah($totalMasuk)</p>
            </div>
        </div>
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-50 text-orange-500 ring-1 ring-orange-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l6.75 6.75M12 4.5L5.25 11.25" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Diambil</p>
                <p class="truncate text-base font-extrabold text-slate-900">@rupiah($totalKeluar)</p>
            </div>
        </div>
        <div class="relative flex items-center gap-3.5 overflow-hidden rounded-2xl bg-gradient-to-r from-red-600 to-orange-500 p-4 text-white shadow-lg shadow-red-500/20">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 ring-1 ring-white/25">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-white/70">Saldo Sekarang</p>
                <p class="truncate text-base font-extrabold">{{ $saldo < 0 ? '-' : '' }}Rp {{ number_format(abs($saldo), 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Form pencatatan --}}
    <div class="card mb-6">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            </span>
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Tambah Transaksi</h2>
                <p class="text-xs text-slate-400">Isi data tabungan yang masuk atau keluar.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('transactions.store') }}" class="p-5 sm:p-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <label for="tanggal" class="form-label">Tanggal <span class="text-red-500">*</span></label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="form-input">
                </div>

                <div class="lg:col-span-3">
                    <label for="jenis" class="form-label">Jenis Transaksi <span class="text-red-500">*</span></label>
                    <select id="jenis" name="jenis" required class="form-select">
                        <option value="debet" @selected(old('jenis', 'debet') === 'debet')>Debet — tabungan masuk</option>
                        <option value="kredit" @selected(old('jenis') === 'kredit')>Kredit — tabungan keluar</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="nominal" class="form-label">Nominal <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-xs font-extrabold text-slate-400">Rp</span>
                        <input id="nominal" name="nominal" type="number" min="1" step="any" inputmode="numeric" value="{{ old('nominal') }}" placeholder="0" required class="form-input pl-11 font-semibold">
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <input id="keterangan" name="keterangan" type="text" maxlength="500" value="{{ old('keterangan') }}" placeholder="Contoh: Setoran bulan Desember" class="form-input">
                </div>
            </div>

            <div class="mt-5 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-slate-400">
                    <span class="font-bold text-emerald-600">Debet</span> menambah saldo &middot;
                    <span class="font-bold text-orange-600">Kredit</span> mengurangi saldo.
                </p>
                <button type="submit" class="btn btn-primary sm:w-auto">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    Simpan Transaksi
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel transaksi --}}
    <div class="card">
        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Daftar Transaksi</h2>
                <p class="text-xs text-slate-400">Semua catatan tabungan masuk dan keluar.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-[11px] font-bold text-red-700 ring-1 ring-red-100">
                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                {{ number_format($transactions->count(), 0, ',', '.') }} transaksi
            </span>
        </div>

        <div class="overflow-x-auto p-4 sm:p-5">
            <table id="transactionsTable" class="w-full">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th class="text-right">Nominal</th>
                        <th>Keterangan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td class="text-xs font-semibold text-slate-400">{{ $loop->iteration }}</td>
                            <td data-order="{{ $transaction->tanggal->format('Y-m-d') }}-{{ str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT) }}" class="whitespace-nowrap font-semibold text-slate-600">
                                {{ $transaction->tanggal->translatedFormat('d M Y') }}
                            </td>
                            <td>
                                @if ($transaction->isDebet())
                                    <span class="badge bg-emerald-50 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Debet</span>
                                @else
                                    <span class="badge bg-orange-50 text-orange-700"><span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>Kredit</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right font-extrabold {{ $transaction->isDebet() ? 'text-emerald-600' : 'text-orange-600' }}">
                                {{ $transaction->isDebet() ? '+' : '-' }} @rupiah($transaction->nominal)
                            </td>
                            <td class="max-w-[240px] truncate text-xs text-slate-500" title="{{ $transaction->keterangan }}">{{ $transaction->keterangan ?: '—' }}</td>
                            <td class="whitespace-nowrap text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        class="btn-soft"
                                        title="Edit transaksi"
                                        data-edit
                                        data-action="{{ route('transactions.update', $transaction) }}"
                                        data-tanggal="{{ $transaction->tanggal->format('Y-m-d') }}"
                                        data-jenis="{{ $transaction->jenis }}"
                                        data-nominal="{{ $transaction->nominal }}"
                                        data-keterangan="{{ $transaction->keterangan }}"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                        <span class="hidden sm:inline">Edit</span>
                                    </button>

                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" data-confirm="Yakin ingin menghapus transaksi ini? Tindakan ini tidak dapat dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 transition hover:border-red-200 hover:bg-red-100" title="Hapus transaksi">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                            <span class="hidden sm:inline">Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal edit --}}
    <div id="editModal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-modal-close></div>
        <div class="relative mx-auto flex min-h-full max-w-lg items-center px-4 py-8">
            <div class="w-full overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Edit Transaksi</h3>
                        <p class="text-xs text-slate-400">Perbarui data transaksi yang dipilih.</p>
                    </div>
                    <button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form id="editForm" method="POST" class="space-y-4 p-5">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit_tanggal" class="form-label">Tanggal</label>
                            <input id="edit_tanggal" name="tanggal" type="date" max="{{ now()->format('Y-m-d') }}" required class="form-input">
                        </div>
                        <div>
                            <label for="edit_jenis" class="form-label">Jenis Transaksi</label>
                            <select id="edit_jenis" name="jenis" required class="form-select">
                                <option value="debet">Debet (masuk)</option>
                                <option value="kredit">Kredit (keluar)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="edit_nominal" class="form-label">Nominal</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-xs font-extrabold text-slate-400">Rp</span>
                            <input id="edit_nominal" name="nominal" type="number" min="1" step="any" inputmode="numeric" required class="form-input pl-11 font-semibold">
                        </div>
                    </div>

                    <div>
                        <label for="edit_keterangan" class="form-label">Keterangan</label>
                        <input id="edit_keterangan" name="keterangan" type="text" maxlength="500" class="form-input">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');
            const fields = {
                tanggal: document.getElementById('edit_tanggal'),
                jenis: document.getElementById('edit_jenis'),
                nominal: document.getElementById('edit_nominal'),
                keterangan: document.getElementById('edit_keterangan'),
            };

            const openModal = () => {
                modal?.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            };

            const closeModal = () => {
                modal?.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            document.querySelectorAll('[data-edit]').forEach((button) => {
                button.addEventListener('click', () => {
                    const data = button.dataset;

                    if (form) {
                        form.action = data.action;
                    }

                    fields.tanggal.value = data.tanggal;
                    fields.jenis.value = data.jenis;
                    fields.nominal.value = parseFloat(data.nominal);
                    fields.keterangan.value = data.keterangan ?? '';

                    openModal();
                });
            });

            modal?.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });
        })();

        // Modul Vite dieksekusi setelah DOM selesai diparse, jadi inisialisasi
        // DataTables ditunda sampai event DOMContentLoaded agar window.DataTable tersedia.
        document.addEventListener('DOMContentLoaded', () => {
            if (! window.DataTable) {
                return;
            }

            new window.DataTable('#transactionsTable', {
                responsive: true,
                order: [[1, 'desc']],
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                columnDefs: [
                    {
                        targets: 0,
                        orderable: false,
                        searchable: false,
                        render: (data, type, row, meta) => {
                            const settings = meta?.settings ?? {};
                            const start = settings._iDisplayStart ?? settings.start ?? 0;

                            return start + (meta?.row ?? 0) + 1;
                        },
                    },
                    { targets: 5, orderable: false, searchable: false },
                ],
                language: {
                    search: 'Cari:',
                    searchPlaceholder: 'Cari transaksi...',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ transaksi',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ total transaksi)',
                    zeroRecords: 'Tidak ada transaksi yang cocok',
                    emptyTable: 'Belum ada transaksi. Silakan tambahkan melalui form di atas.',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya',
                    },
                },
            });
        });
    </script>
@endpush
