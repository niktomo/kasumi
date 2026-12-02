<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit;

use Kasumi\Base36Encoder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class Base36EncoderTest extends TestCase
{
    private Base36Encoder $encoder;

    #[\Override]
    protected function setUp(): void
    {
        $this->encoder = new Base36Encoder;
    }

    /**
     * @param  int  $upper  上位32bit
     * @param  int  $lower  下位32bit
     */
    #[Test]
    #[DataProvider('values')]
    public function encode_then_decode_returns_original(int $upper, int $lower, string $expected): void
    {
        // Act
        $encoded = $this->encoder->encode($upper, $lower);
        [$decUpper, $decLower] = $this->encoder->decode($encoded);

        // Assert
        $this->assertSame($expected, $encoded, "({$upper}, {$lower}) の base36 エンコード結果が正しいこと");
        $this->assertSame($upper, $decUpper, "decode した upper が元の {$upper} に戻ること");
        $this->assertSame($lower, $decLower, "decode した lower が元の {$lower} に戻ること");
    }

    /** @return list<array{0: int, 1: int, 2: string}> */
    public static function values(): array
    {
        // upper(7chars) + lower(7chars) = 14chars
        return [
            [0, 0,          '00000000000000'],  // "0000000" + "0000000"
            [0, 1,          '00000000000001'],  // "0000000" + "0000001"
            [0, 9,          '00000000000009'],  // "0000000" + "0000009"
            [0, 10,         '0000000000000a'],  // "0000000" + "000000a"
            [0, 35,         '0000000000000z'],  // "0000000" + "000000z"
            [0, 36,         '00000000000010'],  // "0000000" + "0000010"
            [0, 12345,      '000000000009ix'],  // "0000000" + "00009ix"
            // 各halfの最大値 = 2^32-1 = 4294967295 = "1z141z3" in base36
            [0xFFFFFFFF, 0xFFFFFFFF, '1z141z31z141z3'],
        ];
    }

    #[Test]
    #[DataProvider('lengthValues')]
    public function encoded_string_is_always_14_chars(int $upper, int $lower): void
    {
        // Act
        $encoded = $this->encoder->encode($upper, $lower);

        // Assert
        $this->assertSame(
            14,
            strlen($encoded),
            "({$upper}, {$lower}) のエンコード結果が常に14文字であること"
        );
    }

    /** @return list<array{0: int, 1: int}> */
    public static function lengthValues(): array
    {
        return [
            [0, 0],
            [0, 1],
            [0, 12345],
            [0x7FFFFFFF, 0xFFFFFFFF],  // PHP_INT_MAX
            [0xFFFFFFFF, 0xFFFFFFFF],  // 2^64-1
        ];
    }

    #[Test]
    #[DataProvider('nonCanonicalStrings')]
    public function decode_rejects_non_canonical_string(string $input): void
    {
        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->encoder->decode($input);
    }

    /** @return array<string, array{0: string}> */
    public static function nonCanonicalStrings(): array
    {
        // 同じ ID を表す別表記・範囲外の値を受け付けると、公開 ID をキーにした処理をすり抜けられる
        return [
            'empty' => [''],
            'too short' => ['0000000000000'],
            'too long' => ['000000000000000'],
            'uppercase' => ['00000000SQQ3UO'],
            'invalid characters' => ['!!000000sqq3uo'],
            'trailing newline' => ["00000000sqq3uo\n"],
            'leading space' => [' 0000000sqq3uo'],
            'upper half exceeds 2^32-1' => ['1z141z40000000'],
            'upper half all z' => ['zzzzzzz0000000'],
            'lower half exceeds 2^32-1' => ['00000001z141z4'],
        ];
    }

    #[Test]
    public function decode_accepts_maximum_halves(): void
    {
        // Act
        [$upper, $lower] = $this->encoder->decode('1z141z31z141z3');

        // Assert
        $this->assertSame(0xFFFFFFFF, $upper, '上位 half が 2^32-1 ちょうどなら受け付けること');
        $this->assertSame(0xFFFFFFFF, $lower, '下位 half が 2^32-1 ちょうどなら受け付けること');
    }
}
