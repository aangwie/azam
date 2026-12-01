<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CsrfHandlingTest extends TestCase
{
    private function registerExpiredTokenRoutes(): void
    {
        Route::middleware('web')->post('/__csrf-expired', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        });

        Route::post('/__csrf-expired-no-session', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        });
    }

    public function test_web_form_is_redirected_back_with_input_and_message(): void
    {
        $this->registerExpiredTokenRoutes();

        $response = $this->from('/pencatatan')->post('/__csrf-expired', [
            'keterangan' => 'Setoran awal',
            'nominal' => 150000,
            'password' => 'rahasia-sekali',
            '_token' => 'token-lama',
        ]);

        $response->assertRedirect('/pencatatan');
        $response->assertSessionHas('error');

        $this->assertSame('Setoran awal', session()->getOldInput('keterangan'));
        $this->assertSame('150000', (string) session()->getOldInput('nominal'));
        $this->assertNull(session()->getOldInput('password'));
        $this->assertNull(session()->getOldInput('_token'));
    }

    public function test_json_request_receives_419_with_a_fresh_token(): void
    {
        $this->registerExpiredTokenRoutes();

        $response = $this->postJson('/__csrf-expired');

        $response->assertStatus(419)
            ->assertJsonPath('message', 'Sesi Anda telah berakhir. Silakan kirim ulang.')
            ->assertJsonStructure(['message', 'csrf_token']);

        $this->assertNotEmpty($response->json('csrf_token'));
    }

    public function test_419_page_is_rendered_when_no_session_is_available(): void
    {
        $this->registerExpiredTokenRoutes();

        $this->post('/__csrf-expired-no-session')
            ->assertStatus(419)
            ->assertSee('Sesi Anda telah berakhir');
    }

    public function test_csrf_token_endpoint_returns_the_session_token(): void
    {
        $response = $this->getJson(route('csrf.token'));

        $response->assertOk()->assertJsonStructure(['token']);

        $this->assertSame(session()->token(), $response->json('token'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_csrf_token_endpoint_is_available_to_guests(): void
    {
        $this->assertGuest();

        $this->getJson(route('csrf.token'))->assertOk();
    }
}
