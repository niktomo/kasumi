<?php

declare(strict_types=1);

namespace Kasumi\Tests\Feature\Laravel;

use Illuminate\Support\Facades\Config;
use Kasumi\Laravel\Facades\Kasumi;
use Kasumi\Laravel\KasumiServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class KasumiFacadeTest extends TestCase
{
    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [KasumiServiceProvider::class];
    }

    #[Test]
    public function facade_issues_and_restores_public_ids(): void
    {
        // Given: salt が設定されている
        Config::set('kasumi.scramble_salt', 1234567891);

        // When: Facade 経由で公開 ID を発行し、文字列から元に戻す
        $publicId = (string) Kasumi::scramble(12345);
        $id = Kasumi::unscramble($publicId);

        // Then
        $this->assertSame(12345, $id, 'Facade がコンテナの Scrambler に委譲し、公開 ID が元の ID に戻ること');
    }
}
