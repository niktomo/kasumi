<?php

declare(strict_types=1);

namespace Kasumi\Tests\Feature\Laravel;

use Illuminate\Support\Facades\File;
use Illuminate\Testing\PendingCommand;
use Kasumi\Laravel\KasumiServiceProvider;
use Kasumi\Scrambler;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * kasumi:salt:generate が salt 生成・.env 書き込みをつなぐことを確認する。
 * .env の書き換え方（追記・置換・他の行の保持）の場合分けは Unit の EnvFileTest で検証する。
 */
class SaltGenerateCommandTest extends TestCase
{
    private string $envPath;

    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [KasumiServiceProvider::class];
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = ($this->app ?? $this->fail('Application が初期化されていること'))->basePath('.env');
        File::put($this->envPath, '');
    }

    #[\Override]
    protected function tearDown(): void
    {
        File::delete($this->envPath);

        parent::tearDown();
    }

    /**
     * artisan() は mockConsoleOutput=true（デフォルト）のとき常に PendingCommand を返す。
     *
     * @param  array<string, mixed>  $parameters
     */
    private function runArtisan(string $command, array $parameters = []): PendingCommand
    {
        $result = $this->artisan($command, $parameters);
        $this->assertInstanceOf(PendingCommand::class, $result, 'artisan() が PendingCommand を返すこと');

        return $result;
    }

    private function writtenSalt(): int
    {
        $matched = preg_match('/^KASUMI_SCRAMBLE_SALT=(\d+)$/m', File::get($this->envPath), $matches);
        $this->assertSame(1, $matched, '.env に KASUMI_SCRAMBLE_SALT=<数字> の行があること');

        return (int) $matches[1];
    }

    #[Test]
    public function generated_salt_is_written_to_env_and_accepted_by_scrambler(): void
    {
        // When
        $this->runArtisan('kasumi:salt:generate')->assertSuccessful();

        // Then: 書き込まれた salt で Scrambler が作れ、往復できる（奇数・32bit 範囲の salt であること）
        $scrambler = Scrambler::fromSalt($this->writtenSalt());
        $this->assertSame(
            12345,
            $scrambler->unscramble((string) $scrambler->scramble(12345)),
            '生成された salt がそのまま Scrambler に使えること'
        );
    }

    #[Test]
    public function show_option_prints_salt_without_touching_env(): void
    {
        // When
        $this->runArtisan('kasumi:salt:generate', ['--show' => true])
            ->expectsOutputToContain('KASUMI_SCRAMBLE_SALT=')
            ->assertSuccessful();

        // Then
        $this->assertSame('', File::get($this->envPath), '--show では .env を変更しないこと');
    }

    #[Test]
    public function force_option_replaces_existing_salt_without_confirmation(): void
    {
        // Given: 既に salt が設定されている
        File::put($this->envPath, "KASUMI_SCRAMBLE_SALT=1234567891\n");

        // When
        $this->runArtisan('kasumi:salt:generate', ['--force' => true])->assertSuccessful();

        // Then
        $this->assertSame(
            1,
            substr_count(File::get($this->envPath), 'KASUMI_SCRAMBLE_SALT='),
            'KASUMI_SCRAMBLE_SALT の行が 1 つだけであること'
        );
        $this->assertNotSame(1234567891, $this->writtenSalt(), '--force で既存の salt が新しい値に置き換わること');
    }
}
