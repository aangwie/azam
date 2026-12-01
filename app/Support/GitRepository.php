<?php

namespace App\Support;

use Symfony\Component\Process\Process;
use Throwable;

class GitRepository
{
    /**
     * Determine whether the application directory is a Git repository.
     */
    public static function isRepository(): bool
    {
        return is_dir(base_path('.git'));
    }

    /**
     * Get the URL of the "origin" remote.
     */
    public static function remoteUrl(): ?string
    {
        return self::run(['git', 'remote', 'get-url', 'origin']);
    }

    /**
     * Get the owner/repository pair from the origin remote.
     */
    public static function ownerRepo(): ?string
    {
        $url = self::remoteUrl();

        return $url ? self::parseOwnerRepo($url) : null;
    }

    /**
     * Get the currently checked out branch name.
     */
    public static function branch(): ?string
    {
        $branch = self::run(['git', 'rev-parse', '--abbrev-ref', 'HEAD']);

        return $branch !== null && $branch !== 'HEAD' ? $branch : null;
    }

    /**
     * Get information about the most recent commit.
     *
     * @return array{hash: string, subject: string, date: string}|null
     */
    public static function lastCommit(): ?array
    {
        $output = self::run(['git', 'log', '-1', '--pretty=format:%h%x1f%s%x1f%ad', '--date=short']);

        if ($output === null) {
            return null;
        }

        $parts = explode("\x1f", $output);

        if (count($parts) < 3) {
            return null;
        }

        return [
            'hash' => $parts[0],
            'subject' => $parts[1],
            'date' => $parts[2],
        ];
    }

    /**
     * Extract "owner/repository" from a GitHub remote URL.
     */
    public static function parseOwnerRepo(string $url): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        // Normalize git@github.com:owner/repo.git and ssh://git@github.com/owner/repo.git.
        $normalized = preg_replace('#^ssh://#i', '', $url);
        $normalized = preg_replace('#\.git/?$#i', '', (string) $normalized);

        if (preg_match('#github\.com[:/]([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)/?$#i', (string) $normalized, $matches)) {
            return $matches[1].'/'.$matches[2];
        }

        return null;
    }

    /**
     * Run a Git command from the application root.
     *
     * @param  list<string>  $command
     */
    private static function run(array $command): ?string
    {
        try {
            $process = new Process($command, base_path());
            $process->setTimeout(10);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $output = trim($process->getOutput());

            return $output !== '' ? $output : null;
        } catch (Throwable) {
            return null;
        }
    }
}
