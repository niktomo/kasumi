<?php

declare(strict_types=1);

namespace Kasumi\Tests\Feature\Laravel;

use Illuminate\Support\Facades\Config;
use Kasumi\ChecksumEncoder;
use Kasumi\Encoder;
use Kasumi\Laravel\KasumiServiceProvider;
use Kasumi\Scrambler;
use Kasumi\Tests\Fixtures\PrefixedEncoder;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * KasumiServiceProvider が config・コンテナ・Scrambler をつなぐことを確認する。
 * 設定値の場合分け（salt の範囲・不正なエンコーダ等）は Unit（KasumiConfigTest / ScramblerTest）で検証する。
 */
class KasumiServiceProviderTest extends TestCase
{
    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [KasumiServiceProvider::class];
    }

    #[Test]
    public function configured_encoder_is_used_by_scrambler_and_bound_as_encoder(): void
    {
        // Given: ChecksumEncoder を設定している
        Config::set('kasumi.scramble_salt', 1234567891);
        Config::set('kasumi.encoder', ChecksumEncoder::class);
        $app = $this->app ?? $this->fail('Application が初期化されていること');

        // When: 公開 ID を発行し、受け取った文字列から元に戻す
        $scrambler = $app->make(Scrambler::class);
        $id = $scrambler->unscramble((string) $scrambler->scramble(12345));

        // Then
        $this->assertSame(12345, $id, '設定したエンコーダで発行した公開 ID が元の ID に戻ること');
        $this->assertInstanceOf(
            ChecksumEncoder::class,
            $app->make(Encoder::class),
            'Encoder をコンテナから解決すると、設定で選んだエンコーダが返ること'
        );
    }

    #[Test]
    public function custom_encoder_is_resolved_through_the_container(): void
    {
        // Given: コンストラクタに依存を持つ利用者定義のエンコーダを設定している
        Config::set('kasumi.scramble_salt', 1234567891);
        Config::set('kasumi.encoder', PrefixedEncoder::class);
        $app = $this->app ?? $this->fail('Application が初期化されていること');

        // When
        $encoded = (string) $app->make(Scrambler::class)->scramble(12345);

        // Then
        $this->assertStringStartsWith(
            'u',
            $encoded,
            '利用者定義のエンコーダが依存を注入されたうえで Scrambler に使われること'
        );
    }

    #[Test]
    public function resolving_scrambler_without_salt_fails_with_setup_instructions(): void
    {
        // Given: .env に KASUMI_SCRAMBLE_SALT が無い（(int) env() は 0）
        Config::set('kasumi.scramble_salt', 0);
        $app = $this->app ?? $this->fail('Application が初期化されていること');

        // Then
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('KASUMI_SCRAMBLE_SALT is not set. Run: php artisan kasumi:salt:generate');

        // When
        $app->make(Scrambler::class);
    }
}
