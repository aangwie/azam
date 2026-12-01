<?php

namespace Tests\Unit;

use App\Support\GitRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GitRepositoryTest extends TestCase
{
    #[DataProvider('remoteUrls')]
    public function test_owner_repository_is_parsed_from_github_remote_urls(string $url, ?string $expected): void
    {
        $this->assertSame($expected, GitRepository::parseOwnerRepo($url));
    }

    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function remoteUrls(): array
    {
        return [
            'https with git suffix' => ['https://github.com/aangwie/azam.git', 'aangwie/azam'],
            'https without suffix' => ['https://github.com/aangwie/azam', 'aangwie/azam'],
            'https with token' => ['https://x-access-token:abc@github.com/aangwie/azam.git', 'aangwie/azam'],
            'ssh scp style' => ['git@github.com:aangwie/azam.git', 'aangwie/azam'],
            'ssh url style' => ['ssh://git@github.com/aangwie/azam.git', 'aangwie/azam'],
            'non github host' => ['https://gitlab.com/aangwie/azam.git', null],
            'empty string' => ['', null],
        ];
    }
}
