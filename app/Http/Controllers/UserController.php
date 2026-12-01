<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Show the user management page (admin only).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('transactions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($builder) use ($search) {
                    $builder->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'totalAdmin' => User::query()->where('role', User::ROLE_ADMIN)->count(),
            'totalUser' => User::query()->where('role', User::ROLE_USER)->count(),
            'totalGoogle' => User::query()->whereNotNull('google_id')->count(),
        ]);
    }

    /**
     * Create a new account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda minus.',
            'username.unique' => 'Username sudah dipakai.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
        ], [
            'name' => 'nama',
            'username' => 'username',
            'email' => 'email',
            'password' => 'password',
            'role' => 'peran',
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ]);

        return back()->with('success', 'Akun '.$validated['name'].' berhasil dibuat.');
    }

    /**
     * Update the role or profile of an account.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'password' => ['nullable', 'string', Password::min(8)],
        ], [
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
        ], [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'peran',
            'password' => 'password',
        ]);

        // Jangan sampai admin terakhir kehilangan akses ke menu pengguna.
        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN && $this->adminCount() <= 1) {
            return back()->with('error', 'Tidak dapat mengubah peran admin terakhir. Buat admin lain terlebih dahulu.');
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];

        if (filled($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Data pengguna '.$user->name.' berhasil diperbarui.');
    }

    /**
     * Remove an account and its transactions.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->isAdmin() && $this->adminCount() <= 1) {
            return back()->with('error', 'Tidak dapat menghapus admin terakhir.');
        }

        DB::transaction(function () use ($user) {
            Transaction::query()->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        });

        return back()->with('success', 'Akun '.$user->name.' beserta datanya berhasil dihapus.');
    }

    /**
     * Count the current administrators.
     */
    private function adminCount(): int
    {
        return User::query()->where('role', User::ROLE_ADMIN)->count();
    }
}
