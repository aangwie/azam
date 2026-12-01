<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        return $admin;
    }

    public function test_new_accounts_default_to_the_user_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertSame('User', $user->roleLabel());
    }

    public function test_admin_can_open_the_user_management_page(): void
    {
        $this->actingAsAdmin();

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Daftar Pengguna');
    }

    public function test_regular_users_cannot_open_the_user_management_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_regular_users_cannot_open_the_settings_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('settings.index'))->assertForbidden();
    }

    public function test_admin_can_create_a_new_account_with_a_role(): void
    {
        $this->actingAsAdmin();

        $this->post(route('users.store'), [
            'name' => 'Siti Aminah',
            'username' => 'siti',
            'email' => 'siti@example.com',
            'password' => 'rahasia123',
            'role' => User::ROLE_USER,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'username' => 'siti',
            'email' => 'siti@example.com',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_admin_can_promote_a_user_to_admin(): void
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect();

        $this->assertSame(User::ROLE_ADMIN, $user->refresh()->role);
        $this->assertSame(User::ROLE_ADMIN, $admin->refresh()->role);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->actingAsAdmin();

        $this->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => User::ROLE_USER,
        ])->assertRedirect();

        $this->assertSame(User::ROLE_ADMIN, $admin->refresh()->role);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->actingAsAdmin();

        $this->delete(route('users.destroy', $admin))->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_deleting_an_account_removes_its_transactions(): void
    {
        $this->actingAsAdmin();

        $user = User::factory()->create();

        $transaction = Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 10000,
            'keterangan' => 'Akan terhapus',
        ]);

        $this->delete(route('users.destroy', $user))->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_users_only_see_their_own_transactions_on_the_web_pages(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 10000,
            'keterangan' => 'Milik sendiri',
        ]);

        Transaction::query()->create([
            'user_id' => $other->id,
            'tanggal' => '2026-11-02',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 20000,
            'keterangan' => 'Milik orang lain',
        ]);

        $this->actingAs($user);

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Milik sendiri')
            ->assertDontSee('Milik orang lain');

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_a_user_cannot_edit_another_users_transaction_on_the_web(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $transaction = Transaction::query()->create([
            'user_id' => $other->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 10000,
            'keterangan' => 'Milik orang lain',
        ]);

        $this->actingAs($user);

        $this->put(route('transactions.update', $transaction), [
            'tanggal' => '2026-11-02',
            'jenis' => 'kredit',
            'nominal' => 5000,
            'keterangan' => 'Diubah',
        ])->assertForbidden();

        $this->delete(route('transactions.destroy', $transaction))->assertForbidden();
    }
}
