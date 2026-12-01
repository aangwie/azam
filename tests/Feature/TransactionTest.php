<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_transaction_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/pencatatan')
            ->assertOk()
            ->assertSee('Tambah Transaksi')
            ->assertSee('Daftar Transaksi');
    }

    public function test_user_can_create_a_transaction(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/pencatatan', [
                'tanggal' => now()->toDateString(),
                'jenis' => 'debet',
                'nominal' => 150000,
                'keterangan' => 'Setoran awal',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'jenis' => 'debet',
            'nominal' => 150000,
            'keterangan' => 'Setoran awal',
        ]);
    }

    public function test_nominal_must_be_greater_than_zero(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/pencatatan', [
                'tanggal' => now()->toDateString(),
                'jenis' => 'kredit',
                'nominal' => 0,
            ])
            ->assertSessionHasErrors('nominal');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_user_can_update_and_delete_a_transaction(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'debet',
            'nominal' => 100000,
            'keterangan' => 'Lama',
        ]);

        $this->actingAs($user)
            ->put(route('transactions.update', $transaction), [
                'tanggal' => now()->toDateString(),
                'jenis' => 'kredit',
                'nominal' => 75000,
                'keterangan' => 'Baru',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'jenis' => 'kredit',
            'nominal' => 75000,
            'keterangan' => 'Baru',
        ]);

        $this->actingAs($user)
            ->delete(route('transactions.destroy', $transaction))
            ->assertRedirect();

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_dashboard_shows_last_transactions_and_current_balance(): void
    {
        $user = User::factory()->create();

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jenis' => 'debet',
            'nominal' => 150000,
            'keterangan' => 'Setoran',
        ]);

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'kredit',
            'nominal' => 50000,
            'keterangan' => 'Penarikan',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Nominal Terakhir Diinput')
            ->assertSee('Nominal Terakhir Diambil')
            ->assertSee('Total Saldo Sekarang')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 100.000');
    }
}
