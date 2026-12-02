<?php

declare(strict_types=1);

namespace Kasumi\Tests\Feature;

use Illuminate\Support\Facades\Config;
use Kasumi\Laravel\KasumiServiceProvider;
use Kasumi\Scrambler;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * 値ごとの往復（境界値・PHP_INT_MAX 等）は Unit の ScramblerTest で検証する。
 */
class ScramblerRoundTripTest extends TestCase
{
    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [KasumiServiceProvider::class];
    }

    #[Test]
    public function public_id_issued_by_the_app_is_restored_to_the_original_id(): void
    {
        // Given: salt を設定したアプリが、DI で受け取った Scrambler で公開 ID を発行している
        Config::set('kasumi.scramble_salt', 1234567891);
        $scrambler = ($this->app ?? $this->fail('Application が初期化されていること'))->make(Scrambler::class);
        $publicId = (string) $scrambler->scramble(12345);

        // When: リクエストで受け取った公開 ID を元の ID に戻す
        $id = $scrambler->unscramble($publicId);

        // Then
        $this->assertNotSame('12345', $publicId, '公開 ID は元の ID をそのまま含まないこと');
        $this->assertSame(12345, $id, '公開 ID から元の ID に戻ること');
    }
}
