<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\GitRepository;
use App\Support\SecurityLogger;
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
        $detectedRepo = GitRepository::ownerRepo();
        $detectedBranch = GitRepository::branch();

        return view('settings.index', [
            'hasToken' => filled(Setting::get('github_token')),
            'repo' => (string) (Setting::get('github_repo') ?: $detectedRepo ?: ''),
            'branch' => (string) (Setting::get('github_branch') ?: $detectedBranch ?: 'main'),
            'detectedRepo' => $detectedRepo,
            'detectedBranch' => $detectedBranch,
            'remoteUrl' => GitRepository::remoteUrl(),
            'lastCommit' => GitRepository::lastCommit(),
            'isGitRepository' => GitRepository::isRepository(),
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

        // Repository dan branch otomatis mengikuti remote Git lokal jika
        // admin mengosongkan kolomnya, sehingga cukup mengisi token saja.
        $repo = trim((string) ($validated['github_repo'] ?? '')) ?: GitRepository::ownerRepo();
        $branch = trim((string) ($validated['github_branch'] ?? '')) ?: GitRepository::branch() ?: 'main';

        Setting::put('github_repo', (string) $repo);
        Setting::put('github_branch', $branch);

        SecurityLogger::warning('admin.settings.saved', [
            'user_id' => $request->user()?->id,
            'token_updated' => $request->filled('github_token'),
            'repo' => $repo,
            'branch' => $branch,
        ]);

        return back()->with('success', 'Pengaturan update GitHub berhasil disimpan.');
    }

    /**
     * Pull the latest version of the application from GitHub.
     */
    public function updateApplication(Request $request): RedirectResponse
    {
        $token = (string) Setting::get('github_token', '');
        $repo = (string) (Setting::get('github_repo') ?: GitRepository::ownerRepo() ?: '');
        $branch = (string) (Setting::get('github_branch') ?: GitRepository::branch() ?: 'main');

        if (! GitRepository::isRepository()) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Folder aplikasi ini belum berupa repository Git. Deploy aplikasi dengan perintah git clone dari GitHub terlebih dahulu.',
            ]);
        }

        if (blank($token)) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Simpan Personal Access Token GitHub terlebih dahulu pada form di atas.',
            ]);
        }

        if (blank($repo)) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Repository GitHub tidak terdeteksi otomatis. Isi kolom repository dengan format pemilik/repository, lalu simpan.',
            ]);
        }

        // Validasi ulang nilai dari database/Setting sebelum dipakai sebagai
        // argumen Git agar tidak bisa disisipi opsi (mis. branch diawali "-")
        // atau host lain.
        if (preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo) !== 1) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Repository GitHub tidak valid. Gunakan format pemilik/repository.',
            ]);
        }

        if (
            preg_match('#^[A-Za-z0-9._/-]+$#', $branch) !== 1
            || str_starts_with($branch, '-')
            || str_contains($branch, '..')
        ) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi belum bisa dijalankan',
                'output' => 'Nama branch tidak valid.',
            ]);
        }

        $repositoryUrl = sprintf('https://github.com/%s.git', $repo);
        $basicAuth = base64_encode('x-access-token:'.$token);

        try {
            // Token dikirim lewat environment variable konfigurasi Git
            // (GIT_CONFIG_COUNT/KEY/VALUE), bukan di argumen URL, agar tidak
            // terlihat di daftar proses (ps) atau log command.
            $process = new Process(
                ['git', 'pull', '--ff-only', '--no-edit', '--', $repositoryUrl, $branch],
                base_path(),
                [
                    'GIT_TERMINAL_PROMPT' => '0',
                    'GIT_CONFIG_COUNT' => '1',
                    'GIT_CONFIG_KEY_0' => 'http.https://github.com/.extraheader',
                    'GIT_CONFIG_VALUE_0' => 'Authorization: Basic '.$basicAuth,
                ]
            );
            $process->setTimeout(180);
            $process->run();

            $output = trim($process->getOutput()."\n".$process->getErrorOutput());
            $output = str_replace([$token, $basicAuth], '***', $output);

            if (! $process->isSuccessful()) {
                SecurityLogger::warning('admin.update.failed', [
                    'user_id' => $request->user()?->id,
                    'repo' => $repo,
                    'branch' => $branch,
                ]);

                return back()->with('tool_result', [
                    'status' => 'error',
                    'title' => 'Update aplikasi gagal',
                    'output' => $output !== '' ? $output : 'Perintah git pull gagal dijalankan. Pastikan folder aplikasi adalah hasil clone repository Git.',
                ]);
            }

            Artisan::call('optimize:clear');

            SecurityLogger::warning('admin.update.succeeded', [
                'user_id' => $request->user()?->id,
                'repo' => $repo,
                'branch' => $branch,
            ]);

            return back()->with('tool_result', [
                'status' => 'success',
                'title' => 'Update aplikasi berhasil',
                'output' => ($output !== '' ? $output : 'Aplikasi sudah menggunakan versi terbaru.')."\n\nCache aplikasi berhasil dibersihkan.",
            ]);
        } catch (Throwable $e) {
            return back()->with('tool_result', [
                'status' => 'error',
                'title' => 'Update aplikasi gagal',
                'output' => 'Terjadi kesalahan: '.str_replace([$token, $basicAuth], '***', $e->getMessage()),
            ]);
        }
    }

    /**
     * Run the database migrations.
     */
    public function migrate(Request $request): RedirectResponse
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            SecurityLogger::warning('admin.maintenance.migrate', [
                'user_id' => $request->user()?->id,
            ]);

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
    public function clearCache(Request $request): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');
            $output = trim(Artisan::output());

            SecurityLogger::warning('admin.maintenance.clear_cache', [
                'user_id' => $request->user()?->id,
            ]);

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
