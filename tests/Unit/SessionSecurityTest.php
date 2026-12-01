<?php

namespace Tests\Unit;

use App\Support\SessionSecurity;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    /**
     * @return array<string, array{0: mixed, 1: string, 2: bool|null}>
     */
    public static function flagProvider(): array
    {
        return [
            'true pada http dinetralkan' => [true, 'http://localhost', null],
            'true pada https dipertahankan' => [true, 'https://azam.billnesia.com', true],
            'false pada https dipertahankan' => [false, 'https://azam.billnesia.com', false],
            'false pada http dipertahankan' => [false, 'http://localhost', false],
            'null mengikuti request' => [null, 'https://azam.billnesia.com', null],
            'string true pada http dinetralkan' => ['true', 'http://127.0.0.1:8000', null],
            'string false pada https dipertahankan' => ['false', 'https://azam.billnesia.com', false],
            'string 1 dianggap true' => ['1', 'https://azam.billnesia.com', true],
            'string kosong dianggap tidak diatur' => ['', 'https://azam.billnesia.com', null],
            'nilai tidak dikenal dianggap tidak diatur' => ['ngawur', 'https://azam.billnesia.com', null],
            'http huruf besar tetap dinetralkan' => [true, 'HTTP://localhost', null],
        ];
    }

    #[DataProvider('flagProvider')]
    public function test_secure_cookie_flag_is_detected_safely(mixed $configured, string $appUrl, ?bool $expected): void
    {
        $this->assertSame($expected, SessionSecurity::secureCookieFlag($configured, $appUrl));
    }
}
