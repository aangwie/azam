<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_a_random_admin_password_when_not_configured(): void
    {
        config(['app.admin_initial_password' => null]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_seeder_does_not_reset_an_existing_admin_password(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin',
            'password' => 'PasswordKuatSekali123',
        ]);

        config(['app.admin_initial_password' => 'PasswordLainYangKuat123']);

        $this->seed(AdminSeeder::class);

        $this->assertTrue(Hash::check('PasswordKuatSekali123', $admin->refresh()->password));
    }

    public function test_seeder_uses_configured_initial_password(): void
    {
        config(['app.admin_initial_password' => 'PasswordAwalYangKuat123']);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->assertTrue(Hash::check('PasswordAwalYangKuat123', $admin->password));
    }
}
