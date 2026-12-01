<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTransactionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_dashboard_returns_last_transactions_and_balance(): void
    {
        $user = $this->actingAsUser();

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 500000,
            'keterangan' => 'Setoran awal',
        ]);

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-03',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 250000,
            'keterangan' => 'Setoran kedua',
        ]);

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-04',
            'jenis' => Transaction::JENIS_KREDIT,
            'nominal' => 100000,
            'keterangan' => 'Penarikan',
        ]);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.last_debet.nominal', 250000)
            ->assertJsonPath('data.last_debet.keterangan', 'Setoran kedua')
            ->assertJsonPath('data.last_kredit.nominal', 100000)
            ->assertJsonPath('data.total_masuk', 750000)
            ->assertJsonPath('data.total_keluar', 100000)
            ->assertJsonPath('data.saldo', 650000)
            ->assertJsonCount(3, 'data.recent_transactions');
    }

    public function test_dashboard_only_returns_the_authenticated_users_data(): void
    {
        $user = $this->actingAsUser();
        $other = User::factory()->create();

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 100000,
            'keterangan' => 'Milik sendiri',
        ]);

        Transaction::query()->create([
            'user_id' => $other->id,
            'tanggal' => '2026-11-02',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 900000,
            'keterangan' => 'Milik orang lain',
        ]);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_masuk', 100000)
            ->assertJsonPath('data.saldo', 100000)
            ->assertJsonCount(1, 'data.recent_transactions');

        $this->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.keterangan', 'Milik sendiri')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_transactions_are_paginated_with_summary(): void
    {
        $user = $this->actingAsUser();

        foreach (range(1, 30) as $index) {
            Transaction::query()->create([
                'user_id' => $user->id,
                'tanggal' => '2026-11-'.str_pad((string) (($index % 28) + 1), 2, '0', STR_PAD_LEFT),
                'jenis' => $index % 2 === 0 ? Transaction::JENIS_DEBET : Transaction::JENIS_KREDIT,
                'nominal' => 10000,
                'keterangan' => 'Transaksi '.$index,
            ]);
        }

        $this->getJson('/api/v1/transactions?per_page=10&page=2')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 30)
            ->assertJsonPath('summary.total_masuk', 150000)
            ->assertJsonPath('summary.total_keluar', 150000)
            ->assertJsonPath('summary.saldo', 0);
    }

    public function test_transactions_can_be_filtered_by_type_and_search(): void
    {
        $user = $this->actingAsUser();

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 150000,
            'keterangan' => 'Gaji bulanan',
        ]);

        Transaction::query()->create([
            'user_id' => $user->id,
            'tanggal' => '2026-11-02',
            'jenis' => Transaction::JENIS_KREDIT,
            'nominal' => 50000,
            'keterangan' => 'Beli pulsa',
        ]);

        $this->getJson('/api/v1/transactions?jenis=debet&q=gaji')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.keterangan', 'Gaji bulanan')
            ->assertJsonPath('summary.total_masuk', 150000)
            ->assertJsonPath('summary.total_keluar', 0);
    }

    public function test_transaction_can_be_created_updated_and_deleted(): void
    {
        $user = $this->actingAsUser();

        $created = $this->postJson('/api/v1/transactions', [
            'tanggal' => '2026-11-05',
            'jenis' => 'debet',
            'nominal' => 125000,
            'keterangan' => 'Tabungan',
        ])->assertCreated()
            ->assertJsonPath('data.jenis', 'debet')
            ->assertJsonPath('data.nominal', 125000);

        $id = $created->json('data.id');

        $this->assertDatabaseHas('transactions', [
            'id' => $id,
            'user_id' => $user->id,
            'keterangan' => 'Tabungan',
        ]);

        $this->putJson('/api/v1/transactions/'.$id, [
            'tanggal' => '2026-11-06',
            'jenis' => 'kredit',
            'nominal' => 75000,
            'keterangan' => 'Penarikan',
        ])->assertOk()
            ->assertJsonPath('data.jenis', 'kredit')
            ->assertJsonPath('data.nominal', 75000);

        $this->deleteJson('/api/v1/transactions/'.$id)->assertOk();

        $this->assertDatabaseMissing('transactions', ['id' => $id]);
    }

    public function test_transaction_validation_errors_are_returned_as_json(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/v1/transactions', [
            'tanggal' => now()->addDay()->toDateString(),
            'jenis' => 'lainnya',
            'nominal' => 0,
            'keterangan' => str_repeat('a', 501),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal', 'jenis', 'nominal', 'keterangan']);
    }

    public function test_user_cannot_modify_another_users_transaction(): void
    {
        $this->actingAsUser();
        $other = User::factory()->create();

        $transaction = Transaction::query()->create([
            'user_id' => $other->id,
            'tanggal' => '2026-11-01',
            'jenis' => Transaction::JENIS_DEBET,
            'nominal' => 50000,
            'keterangan' => 'Milik orang lain',
        ]);

        $this->putJson('/api/v1/transactions/'.$transaction->id, [
            'tanggal' => '2026-11-02',
            'jenis' => 'kredit',
            'nominal' => 10000,
            'keterangan' => 'Diubah',
        ])->assertForbidden();

        $this->deleteJson('/api/v1/transactions/'.$transaction->id)->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'keterangan' => 'Milik orang lain',
        ]);
    }
}
