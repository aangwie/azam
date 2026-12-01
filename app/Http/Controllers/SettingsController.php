<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Symfony\Component\Process\Process;
use Throwable;

class SettingsController extends Controller
{
    /**
     * Show the application settings page.
     */
    public function index(): View
    {
        return view('settings.index', [
            'hasToken' => filled(Setting::get('github_token')),
            'repo' => (string) Setting::get('github_repo', ''),
            'branch' => (string) Setting::get('github_branch', 'main'),
            'isGitRepository' => is_dir(base_path('.git')),
        ]);
    }

    /**
     * Save the GitHub update configuration.
     */
    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'github_token' => ['nullable', 'string', 'max:255', 'regex:/^github_pat_[A-Za-z0-9_]{10,}$/'],
            'github_repo' => ['nullable', 'string', 'max:200', 'regex:#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#'],
            'github_branch' => ['nullable', 'string', 'max:100', 'regex:#^[A-Za-z0-9._\/-]+$#'],
        ], [
            'github_token.regex' => 'Format token tidak valid. Gunakan token GitHub dengan format github_pat_xxxxxxxxxxx.',
            'github_repo.regex' => 'Format repository tidak valid. Gunakan format pemilik/repository, contoh: azam/tabungan-app.',
            'github_branch.regex' => 'Nama branch tidak valid.',
        ], [
            'github_token' => 'token GitHub',
            'github_repo' => 'repository GitHub',
            'github_branch' => 'branch',
        ]);

        if ($request->filled('github_token')) {
            Setting::put('github_token', $validated['github_token'], true);
        }

        Setting::put('github_repo', trim((string) ($validated['github_repo'] ?? '')));
        Setting::put('github_branch', filled($validated['github_branch'] ?? null) ? $validated['github_branch'] : 'main');

        return back()->with('success', 'Pengaturan update GitHub berhasil disimpan.');
    }

    /**
     * Pull the latest version of the application from GitHub.
     */
    public function updateApplication(): RedirectResponse
    {
        $token = (string) Setting::get('github_token', '');
        $repo = (string) Setting::get('github_repo', '');
        $branch = (string) Setting::get('github_branch', 'main');

        if (blank($token) || blank($repo)) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Lengkapi token GitHub dan repository terlebih dahulu pada form di atas, lalu simpan.',
            ]);
        }

        $repositoryUrl = sprintf('https://x-access-token:%s@github.com/%s.git', $token, $repo);

        try {
            $process = new Process(
                ['git', 'pull', '--no-edit', $repositoryUrl, $branch],
                base_path(),
                ['GIT_TERMINAL_PROMPT' => '0']
            );
            $process->setTimeout(180);
            $process->run();

            $output = trim($process->getOutput()."\n".$process->getErrorOutput());
            $output = str_replace($token, '***', $output);

            if (! $process->isSuccessful()) {
                return back()->with('tool_result', [
                    'status' => 'error',
                    'title' => 'Update aplikasi gagal',
                    'output' => $output !== '' ? $output : 'Perintah git pull gagal dijalankan. Pastikan folder aplikasi adalah hasil clone repository Git.',
                ]);
            }

            Artisan::call('optimize:clear');

            return back()->with('tool_result', [
                'status' => 'success',
                'title' => 'Update aplikasi berhasil',
                'output' => ($output !== '' ? $output : 'Aplikasi sudah menggunakan versi terbaru.')."\n\nCache aplikasi berhasil dibersihkan.",
            ]);
        } catch (Throwable $e) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi gagal',
                'output' => 'Terjadi kesalahan: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Run the database migrations.
     */
    public function migrate(): RedirectResponse
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            return back()->with('tool_result', [
                'status' => 'success',
                'title' => 'Migrasi database selesai',
                'output' => $output !== '' ? $output : 'Tidak ada migrasi yang perlu dijalankan.',
            ]);
        } catch (Throwable $e) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Migrasi database gagal',
                'output' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Clear all application caches.
     */
    public function clearCache(): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');
            $output = trim(Artisan::output());

            return back()->with('tool_result', [
                'status' => 'success',
                'title' => 'Cache berhasil dibersihkan',
                'output' => $output !== '' ? $output : 'Semua cache aplikasi telah dibersihkan.',
            ]);
        } catch (Throwable $e) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Gagal membersihkan cache',
                'output' => $e->getMessage(),
            ]);
        }
    }
}
