<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\GitRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_can_be_rendered(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Update Aplikasi via GitHub')
            ->assertSee('Pemeliharaan Sistem')
            ->assertSee('Clear Cache');
    }

    public function test_github_token_is_stored_encrypted(): void
    {
        $user = User::factory()->admin()->create();
        $token = 'github_pat_'.str_repeat('a', 30);

        $this->actingAs($user)
            ->post(route('settings.save'), [
                'github_token' => $token,
                'github_repo' => 'pemilik/repository',
                'github_branch' => 'main',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rawValue = DB::table('settings')->where('key', 'github_token')->value('value');

        $this->assertNotSame($token, $rawValue);
        $this->assertSame($token, Setting::get('github_token'));
        $this->assertSame('pemilik/repository', Setting::get('github_repo'));
        $this->assertSame('main', Setting::get('github_branch'));
    }

    public function test_github_token_must_use_the_expected_format(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('settings.save'), [
                'github_token' => 'token-tidak-valid',
                'github_repo' => 'pemilik/repository',
            ])
            ->assertSessionHasErrors('github_token');
    }

    public function test_update_fails_gracefully_without_configuration(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('settings.update'))
            ->assertRedirect()
            ->assertSessionHas('tool_result', fn (array $result) => $result['status'] === 'error');
    }

    public function test_cache_can_be_cleared(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('settings.clear-cache'))
            ->assertRedirect()
            ->assertSessionHas('tool_result', fn (array $result) => $result['status'] === 'success');
    }

    public function test_database_migration_can_be_run(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('settings.migrate'))
            ->assertRedirect()
            ->assertSessionHas('tool_result', fn (array $result) => $result['status'] === 'success');
    }

    public function test_tool_result_is_displayed_after_a_failed_update(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->from(route('settings.index'))
            ->followingRedirects()
            ->post(route('settings.update'))
            ->assertOk()
            ->assertSee('Update aplikasi belum bisa dijalankan');
    }

    public function test_settings_page_shows_the_repository_detected_from_git(): void
    {
        $repo = GitRepository::ownerRepo();

        if ($repo === null) {
            $this->markTestSkipped('Lingkungan pengujian bukan repository Git dengan remote GitHub.');
        }

        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Repository terdeteksi otomatis')
            ->assertSee($repo);
    }

    public function test_repository_can_be_left_blank_when_git_remote_is_available(): void
    {
        $repo = GitRepository::ownerRepo();

        if ($repo === null) {
            $this->markTestSkipped('Lingkungan pengujian bukan repository Git dengan remote GitHub.');
        }

        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('settings.save'), [
                'github_token' => 'github_pat_'.str_repeat('b', 30),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($repo, Setting::get('github_repo'));
    }
}
