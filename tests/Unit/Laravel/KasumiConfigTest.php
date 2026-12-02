<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit\Laravel;

use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\Laravel\KasumiConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class KasumiConfigTest extends TestCase
{
    #[Test]
    public function salt_returns_configured_integer(): void
    {
        // Act
        $salt = KasumiConfig::salt(1234567891);

        // Assert
        $this->assertSame(1234567891, $salt, '整数の salt が設定されていればその値を返すこと');
    }

    #[Test]
    #[DataProvider('missingSalts')]
    public function salt_rejects_missing_value(mixed $value): void
    {
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('KASUMI_SCRAMBLE_SALT is not set. Run: php artisan kasumi:salt:generate');

        // Act
        KasumiConfig::salt($value);
    }

    /** @return array<string, array{0: mixed}> */
    public static function missingSalts(): array
    {
        // config/kasumi.php は (int) env(...) なので、.env に無ければ 0 になる
        return [
            'zero (env not set)' => [0],
            'null' => [null],
            'numeric string' => ['1234567891'],
            'empty string' => [''],
        ];
    }

    #[Test]
    #[DataProvider('encoderClasses')]
    public function encoder_class_returns_class_implementing_encoder(string $class): void
    {
        // Act
        $result = KasumiConfig::encoderClass($class);

        // Assert
        $this->assertSame($class, $result, 'Encoder を実装したクラス名ならそのまま返すこと');
    }

    /** @return array<string, array{0: string}> */
    public static function encoderClasses(): array
    {
        return [
            'Base36Encoder' => [Base36Encoder::class],
            'ChecksumEncoder' => [ChecksumEncoder::class],
        ];
    }

    #[Test]
    #[DataProvider('invalidEncoderClasses')]
    public function encoder_class_rejects_value_not_implementing_encoder(mixed $value, string $expectedMessage): void
    {
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        // Act
        KasumiConfig::encoderClass($value);
    }

    /** @return array<string, array{0: mixed, 1: string}> */
    public static function invalidEncoderClasses(): array
    {
        return [
            'class not implementing Encoder' => [\stdClass::class, 'kasumi.encoder [stdClass] must implement Kasumi\Encoder.'],
            'non-existent class' => ['App\Missing', 'kasumi.encoder [App\Missing] must implement Kasumi\Encoder.'],
            'not a string' => [123, 'kasumi.encoder [int] must implement Kasumi\Encoder.'],
        ];
    }
}
