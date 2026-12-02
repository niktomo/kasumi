<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit;

use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\Encoder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ChecksumEncoderTest extends TestCase
{
    private ChecksumEncoder $encoder;

    #[\Override]
    protected function setUp(): void
    {
        $this->encoder = new ChecksumEncoder(new Base36Encoder);
    }

    // -------------------------------------------------------------------------
    // 出力長
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('roundTripValues')]
    public function encoded_string_is_always_19_chars(int $upper, int $lower): void
    {
        // Act
        $encoded = $this->encoder->encode($upper, $lower);

        // Assert
        $this->assertSame(
            19,
            strlen($encoded),
            "({$upper}, {$lower}) のエンコード結果が常に19文字であること"
        );
    }

    // -------------------------------------------------------------------------
    // ラウンドトリップ
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('roundTripValues')]
    public function encode_then_decode_returns_original(int $upper, int $lower): void
    {
        // Act
        $encoded = $this->encoder->encode($upper, $lower);
        [$decUpper, $decLower] = $this->encoder->decode($encoded);

        // Assert
        $this->assertSame($upper, $decUpper, "decode した upper が元の {$upper} に戻ること");
        $this->assertSame($lower, $decLower, "decode した lower が元の {$lower} に戻ること");
    }

    /** @return list<array{0: int, 1: int}> */
    public static function roundTripValues(): array
    {
        return [
            [0, 0],
            [0, 1],
            [0, 12345],
            [0, 0xFFFFFFFF],
            [1, 0],
            [0xFFFFFFFF, 0xFFFFFFFF],
            [0x7FFFFFFF, 0xFFFFFFFF],
        ];
    }

    // -------------------------------------------------------------------------
    // 決定論的
    // -------------------------------------------------------------------------

    #[Test]
    public function encode_is_deterministic(): void
    {
        // Act
        $first = $this->encoder->encode(0, 99999);
        $second = $this->encoder->encode(0, 99999);

        // Assert
        $this->assertSame($first, $second, '同じ入力は常に同じエンコード結果になること');
    }

    // -------------------------------------------------------------------------
    // 異なる入力 → 異なる出力
    // -------------------------------------------------------------------------

    #[Test]
    public function different_inputs_produce_different_encodings(): void
    {
        // Act
        $a = $this->encoder->encode(0, 1);
        $b = $this->encoder->encode(0, 2);

        // Assert
        $this->assertNotSame($a, $b, '異なる入力は異なるエンコード結果を生成すること');
    }

    // -------------------------------------------------------------------------
    // decode: 不正な入力の拒否
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('wrongLengthStrings')]
    public function decode_rejects_string_of_wrong_length(string $input): void
    {
        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->encoder->decode($input);
    }

    /** @return array<string, array{0: string}> */
    public static function wrongLengthStrings(): array
    {
        return [
            'empty' => [''],
            'too short' => ['abc'],
            'one character short' => [str_repeat('0', 18)],
            'one character long' => [str_repeat('0', 20)],
        ];
    }

    /**
     * 仕様: 正しい出力のどの 1 文字を書き換えても拒否される（プレフィックス・フィラー・本体の配置に依存しない）。
     */
    #[Test]
    #[DataProvider('everyPosition')]
    public function decode_rejects_any_single_character_change(int $position): void
    {
        // Arrange
        $changed = $this->encoder->encode(0, 12345);
        $changed[$position] = $changed[$position] === 'z' ? '0' : 'z';

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->encoder->decode($changed);
    }

    /** @return array<string, array{0: int}> */
    public static function everyPosition(): array
    {
        $cases = [];

        foreach (range(0, 18) as $position) {
            $cases["position {$position}"] = [$position];
        }

        return $cases;
    }

    #[Test]
    public function decode_rejects_non_canonical_body_even_with_matching_checksum(): void
    {
        // Arrange — チェックサムは公開アルゴリズムなので、大文字の本体にも正しいチェックサムを付けられる
        $uppercaseInner = new ChecksumEncoder(new class implements Encoder
        {
            #[\Override]
            public function encode(int $upper, int $lower): string
            {
                return strtoupper((new Base36Encoder)->encode($upper, $lower));
            }

            #[\Override]
            public function decode(string $s): array
            {
                return [0, 0];
            }
        });
        $forged = $uppercaseInner->encode(0, 12345);

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->encoder->decode($forged);
    }
}
