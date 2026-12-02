<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit;

use Kasumi\Base36Encoder;
use Kasumi\Encoder;
use Kasumi\ScrambledValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ScrambledValueTest extends TestCase
{
    #[Test]
    #[DataProvider('combinableHalves')]
    public function to_int_combines_halves_into_one_integer(int $upper, int $lower, int $expected): void
    {
        // Arrange
        $value = new ScrambledValue($upper, $lower, new Base36Encoder);

        // Act
        $result = $value->toInt();

        // Assert
        $this->assertSame($expected, $result, "toInt() が upper={$upper}, lower={$lower} を 1 つの整数 {$expected} として返すこと");
    }

    /** @return array<string, array{0: int, 1: int, 2: int}> */
    public static function combinableHalves(): array
    {
        return [
            'zero' => [0, 0, 0],
            'lower only' => [0, 12345, 12345],
            'upper only' => [1, 0, 0x100000000],
            'PHP_INT_MAX' => [0x7FFFFFFF, 0xFFFFFFFF, PHP_INT_MAX],
        ];
    }

    #[Test]
    public function to_int_throws_when_value_exceeds_php_int_max(): void
    {
        // Arrange — upper = 2^31 以上は PHP の int（63bit）に収まらない
        $value = new ScrambledValue(0x80000000, 0, new Base36Encoder);

        // Assert
        $this->expectException(\OverflowException::class);

        // Act
        $value->toInt();
    }

    #[Test]
    public function to_string_delegates_to_encoder(): void
    {
        // Arrange
        $encoder = new class implements Encoder
        {
            #[\Override]
            public function encode(int $upper, int $lower): string
            {
                return "encoded:{$upper},{$lower}";
            }

            #[\Override]
            public function decode(string $s): array
            {
                return [0, 0];
            }
        };
        $value = new ScrambledValue(1, 42, $encoder);

        // Act
        $result = (string) $value;

        // Assert
        $this->assertSame('encoded:1,42', $result, '文字列化すると Encoder::encode(upper, lower) の結果になること');
    }
}
