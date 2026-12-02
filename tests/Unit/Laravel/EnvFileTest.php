<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit\Laravel;

use Kasumi\Laravel\Console\EnvFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EnvFileTest extends TestCase
{
    #[Test]
    #[DataProvider('saltPresence')]
    public function has_salt_detects_only_an_active_salt_line(string $content, bool $expected): void
    {
        // Act
        $result = EnvFile::hasSalt($content);

        // Assert
        $this->assertSame($expected, $result, '行頭の KASUMI_SCRAMBLE_SALT= だけを設定済みとみなすこと');
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function saltPresence(): array
    {
        return [
            'empty' => ['', false],
            'other variables only' => ["APP_NAME=x\n", false],
            'salt line' => ["KASUMI_SCRAMBLE_SALT=3\n", true],
            'salt line among others' => ["APP_NAME=x\nKASUMI_SCRAMBLE_SALT=3\nAPP_ENV=local\n", true],
            'commented out' => ["# KASUMI_SCRAMBLE_SALT=3\n", false],
            'key as suffix of another key' => ["OLD_KASUMI_SCRAMBLE_SALT=3\n", false],
        ];
    }

    #[Test]
    #[DataProvider('rewrites')]
    public function with_salt_sets_salt_line(string $content, string $expected): void
    {
        // Act
        $result = EnvFile::withSalt($content, 7);

        // Assert
        $this->assertSame($expected, $result, 'salt の行を置き換えるか末尾に 1 行だけ追加し、他の行は変えないこと');
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function rewrites(): array
    {
        return [
            'empty file' => ['', "KASUMI_SCRAMBLE_SALT=7\n"],
            'append after trailing newline' => ["APP_NAME=x\n", "APP_NAME=x\nKASUMI_SCRAMBLE_SALT=7\n"],
            'append without trailing newline' => ['APP_NAME=x', "APP_NAME=x\nKASUMI_SCRAMBLE_SALT=7\n"],
            'replace existing value' => ["KASUMI_SCRAMBLE_SALT=3\n", "KASUMI_SCRAMBLE_SALT=7\n"],
            'replace among other lines' => [
                "APP_NAME=x\nKASUMI_SCRAMBLE_SALT=3\nAPP_ENV=local\n",
                "APP_NAME=x\nKASUMI_SCRAMBLE_SALT=7\nAPP_ENV=local\n",
            ],
            'keep commented line and append' => [
                "# KASUMI_SCRAMBLE_SALT=3\n",
                "# KASUMI_SCRAMBLE_SALT=3\nKASUMI_SCRAMBLE_SALT=7\n",
            ],
        ];
    }
}
