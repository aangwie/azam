<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seed the initial administrator account.
     *
     * Password diambil dari ADMIN_INITIAL_PASSWORD (minimal 12 karakter).
     * Bila tidak diisi, seeder membuat password acak yang kuat dan
     * menampilkannya sekali di konsol. Akun yang sudah ada tidak diubah agar
     * menjalankan ulang seeder tidak mengembalikan password lama/default.
     */
    public function run(): void
    {
        if (User::query()->where('username', 'admin')->exists()) {
            $this->command?->info('Akun admin sudah ada; password tidak diubah.');

            return;
        }

        $configured = trim((string) config('app.admin_initial_password', ''));
        $generated = false;

        if (strlen($configured) < 12) {
            if ($configured !== '') {
                $this->command?->warn('ADMIN_INITIAL_PASSWORD kurang dari 12 karakter; seeder memakai password acak.');
            }

            $configured = Str::password(24);
            $generated = true;
        }

        User::query()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@azam.local',
            'password' => Hash::make($configured),
            'email_verified_at' => now(),
            'role' => User::ROLE_ADMIN,
        ]);

        if ($generated) {
            $this->command?->warn('Password admin awal (simpan sekarang, tidak akan ditampilkan lagi): '.$configured);
        }
    }
}
