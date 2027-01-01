@extends('layouts.app')

@section('title', 'Pengguna')
@section('subtitle', 'Kelola akun, peran admin/user, dan hak akses aplikasi.')

@section('content')
    {{-- Ringkasan --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Admin</p>
                <p class="truncate text-base font-extrabold text-slate-900">{{ number_format($totalAdmin, 0, ',', '.') }} akun</p>
            </div>
        </div>
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-50 text-orange-500 ring-1 ring-orange-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">User</p>
                <p class="truncate text-base font-extrabold text-slate-900">{{ number_format($totalUser, 0, ',', '.') }} akun</p>
            </div>
        </div>
        <div class="relative flex items-center gap-3.5 overflow-hidden rounded-2xl bg-gradient-to-r from-red-600 to-orange-500 p-4 text-white shadow-lg shadow-red-500/20">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 ring-1 ring-white/25">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-4.5-4.5v4.5m0-4.5H9m13.5 0l-9 9" /></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-white/70">Terhubung Google</p>
                <p class="truncate text-base font-extrabold">{{ number_format($totalGoogle, 0, ',', '.') }} akun</p>
            </div>
        </div>
    </div>


    {{-- Form tambah akun --}}
    <div class="card mb-6">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            </span>
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Tambah Akun</h2>
                <p class="text-xs text-slate-400">Buat akun baru dengan peran admin atau user.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('users.store') }}" class="p-5 sm:p-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <label for="name" class="form-label">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Contoh: Siti Aminah" class="form-input">
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-3">
                    <label for="username" class="form-label">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required placeholder="contoh: siti" class="form-input">
                    @error('username') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="email@contoh.com" class="form-input">
                    @error('email') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-3">
                    <label for="role" class="form-label">Peran</label>
                    <select id="role" name="role" class="form-select">
                        <option value="user" @selected(old('role') === 'user')>User</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                    @error('role') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-9">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" name="password" type="password" required minlength="8" placeholder="Minimal 8 karakter" class="form-input">
                    @error('password') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end lg:col-span-3">
                    <button type="submit" class="btn btn-primary w-full">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        Simpan Akun
                    </button>
                </div>
            </div>
        </form>

    {{-- Daftar pengguna --}}
    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Daftar Pengguna</h2>
                <p class="text-xs text-slate-400">Setiap akun memiliki catatan transaksi sendiri.</p>
            </div>
            <form method="GET" action="{{ route('users.index') }}" class="flex items-center gap-2">
                <input name="q" type="text" value="{{ $search }}" placeholder="Cari nama, username, email..." class="form-input h-10 w-full sm:w-64">
                <button type="submit" class="btn btn-secondary h-10 shrink-0">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-5 py-3 sm:px-6">Pengguna</th>
                        <th class="px-4 py-3">Peran</th>
                        <th class="px-4 py-3 text-center">Transaksi</th>
                        <th class="px-4 py-3">Login</th>
                        <th class="px-4 py-3 text-right sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $item)
                        <tr class="align-middle">
                            <td class="px-5 py-3.5 sm:px-6">
                                <div class="flex items-center gap-3">
                                    @if ($item->avatar)
                                        <img src="{{ $item->avatar }}" alt="{{ $item->name }}" referrerpolicy="no-referrer" class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-white">
                                    @else
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-red-600 to-orange-500 text-xs font-bold text-white">{{ $item->initials() }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-slate-800">{{ $item->name }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ $item->username ? '@'.$item->username : '—' }} &middot; {{ $item->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="badge {{ $item->isAdmin() ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600' }}">{{ $item->roleLabel() }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-semibold text-slate-600">{{ number_format($item->transactions_count, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5">
                                @if ($item->google_id)
                                    <span class="badge bg-emerald-50 text-emerald-700">Google</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-500">Password</span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 sm:px-6">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button"
                                        class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title="Ubah data"
                                        data-edit
                                        data-action="{{ route('users.update', $item) }}"
                                        data-name="{{ $item->name }}"
                                        data-email="{{ $item->email }}"
                                        data-role="{{ $item->role }}">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                    </button>
                                    @if ($item->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $item) }}" data-confirm="Hapus akun ini beserta seluruh transaksinya?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600" title="Hapus akun">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada pengguna yang cocok dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- Modal ubah pengguna --}}
    <div id="editUserModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="text-sm font-extrabold text-slate-900">Ubah Data Pengguna</h3>
                <button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form id="editUserForm" method="POST" class="space-y-4 p-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit_name" class="form-label">Nama lengkap</label>
                    <input id="edit_name" name="name" type="text" required class="form-input">
                </div>
                <div>
                    <label for="edit_email" class="form-label">Email</label>
                    <input id="edit_email" name="email" type="email" required class="form-input">
                </div>
                <div>
                    <label for="edit_role" class="form-label">Peran</label>
                    <select id="edit_role" name="role" class="form-select">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label for="edit_password" class="form-label">Password baru <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="edit_password" name="password" type="password" minlength="8" placeholder="Kosongkan jika tidak diubah" class="form-input">
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" data-modal-close class="btn btn-soft">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            const modal = document.getElementById('editUserModal');
            const form = document.getElementById('editUserForm');
            const nameField = document.getElementById('edit_name');
            const emailField = document.getElementById('edit_email');
            const roleField = document.getElementById('edit_role');
            const passwordField = document.getElementById('edit_password');

            const openModal = () => {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            const closeModal = () => {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            document.querySelectorAll('[data-edit]').forEach((button) => {
                button.addEventListener('click', () => {
                    const data = button.dataset;

                    if (form) {
                        form.action = data.action;
                    }

                    nameField.value = data.name ?? '';
                    emailField.value = data.email ?? '';
                    roleField.value = data.role ?? 'user';
                    passwordField.value = '';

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
    </script>
@endpush

