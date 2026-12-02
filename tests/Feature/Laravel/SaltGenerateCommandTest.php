<?php

declare(strict_types=1);

namespace Kasumi\Tests\Feature\Laravel;

use Illuminate\Testing\PendingCommand;
use Kasumi\Laravel\KasumiServiceProvider;
use Orchestra\Testbench\TestCase;

class SaltGenerateCommandTest extends TestCase
{
    private string $envPath;

    protected function getPackageProviders($app): array
    {
        return [KasumiServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = ($this->app ?? $this->fail('App not initialized.'))->basePath('.env');
        file_put_contents($this->envPath, '');
    }

    protected function tearDown(): void
    {
        unlink($this->envPath);

        parent::tearDown();
    }

    /**
     * artisan() は mockConsoleOutput=true（デフォルト）のとき常に PendingCommand を返す。
     * PHPStan のユニオン型 PendingCommand|int を型安全に解決するラッパー。
     *
     * @param  array<string, mixed>  $parameters
     */
    private function runArtisan(string $command, array $parameters = []): PendingCommand
    {
        $result = $this->artisan($command, $parameters);
        $this->assertInstanceOf(PendingCommand::class, $result);

        return $result;
    }

    public function test_writes_salt_to_env_file(): void
    {
        // When
        $this->runArtisan('kasumi:salt:generate')->assertSuccessful();

        // Then
        $content = file_get_contents($this->envPath);
        assert(is_string($content));
        $this->assertMatchesRegularExpression(
            '/^KASUMI_SCRAMBLE_SALT=\d+$/m',
            $content,
            '.env に KASUMI_SCRAMBLE_SALT=<数字> が書き込まれること'
        );
    }

    public function test_written_salt_is_odd(): void
    {
        // When
        $this->runArtisan('kasumi:salt:generate')->assertSuccessful();

        // Then
        $content = file_get_contents($this->envPath);
        assert(is_string($content));
        $matched = preg_match('/^KASUMI_SCRAMBLE_SALT=(\d+)$/m', $content, $matches);
        $this->assertSame(1, $matched, 'KASUMI_SCRAMBLE_SALT のパターンが .env に存在すること');
        $this->assertSame(
            1,
            (int) $matches[1] % 2,
            '生成された salt が奇数であること'
        );
    }

    public function test_show_option_displays_salt_without_writing(): void
    {
        // When
        $this->runArtisan('kasumi:salt:generate --show')->assertSuccessful();

        // Then
        $content = file_get_contents($this->envPath);
        assert(is_string($content));
        $this->assertStringNotContainsString(
            'KASUMI_SCRAMBLE_SALT',
            $content,
            '--show オプションでは .env を変更しないこと'
        );
    }

    public function test_salt_is_written_when_env_only_has_a_commented_out_line(): void
    {
        // Given: .env にはコメントアウトされた salt 行だけがある
        $env = '# KASUMI_SCRAMBLE_SALT=1234567891'.PHP_EOL;
        file_put_contents($this->envPath, $env);

        // When
        $this->runArtisan('kasumi:salt:generate')->assertSuccessful()->run();

        // Then
        $content = (string) file_get_contents($this->envPath);
        $this->assertSame(1, preg_match_all('/^KASUMI_SCRAMBLE_SALT=\d+$/m', $content), '有効な KASUMI_SCRAMBLE_SALT 行がちょうど 1 行書き込まれること');
        $this->assertStringStartsWith($env, $content, 'コメント行はそのまま残ること');
    }

    public function test_force_option_overwrites_existing_salt(): void
    {
        // Given
        $oldSalt = '1234567891';
        file_put_contents($this->envPath, 'KASUMI_SCRAMBLE_SALT='.$oldSalt.PHP_EOL);

        // When
        $this->runArtisan('kasumi:salt:generate --force')->assertSuccessful();

        // Then
        $content = file_get_contents($this->envPath);
        assert(is_string($content));

        $lines = array_filter(explode(PHP_EOL, $content), fn ($l) => str_starts_with($l, 'KASUMI_SCRAMBLE_SALT='));
        $this->assertCount(1, $lines, 'KASUMI_SCRAMBLE_SALT のエントリが1つだけであること');

        $matched = preg_match('/^KASUMI_SCRAMBLE_SALT=(\d+)$/m', $content, $matches);
        $this->assertSame(1, $matched, 'KASUMI_SCRAMBLE_SALT のパターンが .env に存在すること');
        $this->assertNotSame($oldSalt, $matches[1], '--force オプションで既存の値が新しい値に上書きされること');
    }
}
