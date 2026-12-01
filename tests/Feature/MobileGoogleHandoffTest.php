<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MobileGoogleHandoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_code_is_exchanged_for_an_api_token(): void
    {
        $user = User::factory()->create(['email' => 'android@example.com']);

        Cache::put(
            GoogleController::cacheKey('kode-uji'),
            ['user_id' => $user->id, 'device_name' => 'Pixel 8'],
            now()->addMinutes(5),
        );

        $response = $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'kode-uji',
            'device_name' => 'Pixel 8',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'android@example.com');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_a_code_can_only_be_used_once(): void
    {
        $user = User::factory()->create();

        Cache::put(
            GoogleController::cacheKey('sekali-pakai'),
            ['user_id' => $user->id, 'device_name' => 'android'],
            now()->addMinutes(5),
        );

        $this->postJson('/api/v1/auth/google/exchange', ['code' => 'sekali-pakai'])
            ->assertOk();

        $this->postJson('/api/v1/auth/google/exchange', ['code' => 'sekali-pakai'])
            ->assertStatus(422);
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/google/exchange', ['code' => 'tidak-ada'])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_the_code_is_required(): void
    {
        $this->postJson('/api/v1/auth/google/exchange', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }
}
