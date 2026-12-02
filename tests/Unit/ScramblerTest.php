<?php

declare(strict_types=1);

namespace Kasumi\Tests\Unit;

use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\ScrambledValue;
use Kasumi\Scrambler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ScramblerTest extends TestCase
{
    private const int SALT = 3;

    private Scrambler $scrambler;

    #[\Override]
    protected function setUp(): void
    {
        $this->scrambler = Scrambler::fromSalt(self::SALT);
    }

    /** @param non-negative-int $n */
    #[Test]
    #[DataProvider('integers')]
    public function scramble_is_involutory(int $n): void
    {
        // Act — ScrambledValue を直接渡すことで toInt() の overflow を回避
        $result = $this->scrambler->scramble($this->scrambler->scramble($n))->toInt();

        // Assert
        $this->assertSame(
            $n,
            $result,
            "scramble(scramble({$n})) = {$n} となること（involution）"
        );
    }

    /** @return array<string, array{0: non-negative-int}> */
    public static function integers(): array
    {
        return [
            'zero' => [0],
            'one' => [1],
            'typical' => [42],
            'large' => [1000000],
            '32bit all 1s' => [0xFFFFFFFF],   // lower=0xFFFFFFFF, upper=0
            '32bit high-bit 0' => [0x7FFFFFFF],   // lower=0x7FFFFFFF, upper=0
            '33bit all 1s' => [0x1FFFFFFFF],  // lower=0xFFFFFFFF, upper=1（境界またぎ）
            '33bit low-bit 0' => [0x1FFFFFFFE],  // lower=0xFFFFFFFE, upper=1
            'max' => [PHP_INT_MAX],
        ];
    }

    /** @param positive-int $n */
    #[Test]
    #[DataProvider('nonFixedPointIntegers')]
    public function scramble_produces_different_value(int $n): void
    {
        // Arrange — n < 2^32 なので identity encoding は encode(0, n)
        $encoder = new Base36Encoder;
        $identityStr = $encoder->encode(0, $n);

        // Act
        $scrambledStr = (string) $this->scrambler->scramble($n);

        // Assert
        $this->assertNotSame($identityStr, $scrambledStr, "scramble({$n}) が元の値と異なること");
    }

    /** @return list<array{0: positive-int}> */
    public static function nonFixedPointIntegers(): array
    {
        return [
            [1],
            [12345],
            [1_000_000],
        ];
    }

    #[Test]
    public function scramble_zero_is_fixed_point(): void
    {
        // Act
        $result = $this->scrambler->scramble(0)->toInt();

        // Assert
        $this->assertSame(0, $result, 'scramble(0) = 0 （trivial fixed point）であること');
    }

    #[Test]
    public function scramble_is_deterministic(): void
    {
        // Arrange
        $n = 99999;

        // Act
        $first = (string) $this->scrambler->scramble($n);
        $second = (string) $this->scrambler->scramble($n);

        // Assert
        $this->assertSame($first, $second, '同じ入力に対して常に同じ値を返すこと');
    }

    #[Test]
    public function scramble_throws_for_negative(): void
    {
        // Assert (expectException は Act の前に宣言する必要がある)
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Value must be non-negative/');

        // Act
        $this->scrambler->scramble(-1);
    }

    #[Test]
    public function involutory_with_another_salt(): void
    {
        // Arrange
        $scrambler = Scrambler::fromSalt(1234567891);
        $original = 7654321;

        // Act
        $result = $scrambler->scramble($scrambler->scramble($original))->toInt();

        // Assert
        $this->assertSame(
            $original,
            $result,
            '別の奇数 salt でも involution が成立すること'
        );
    }

    #[Test]
    public function to_string_uses_encoder(): void
    {
        // Arrange
        $scrambler = Scrambler::fromSalt(self::SALT, new Base36Encoder);

        // Act
        $result = $scrambler->scramble(12345);

        // Assert
        $this->assertMatchesRegularExpression(
            '/^[0-9a-z]{14}$/',
            (string) $result,
            'Base36Encoder を使うと 14文字の 0-9a-z の文字列になること'
        );
    }

    #[Test]
    public function scramble_accepts_scrambled_value_as_input(): void
    {
        // Arrange
        $original = 12345;

        // Act
        $scrambled = $this->scrambler->scramble($original);
        $unscrambled = $this->scrambler->scramble($scrambled);

        // Assert
        $this->assertSame(
            $original,
            $unscrambled->toInt(),
            'ScrambledValue を引数に渡すと元の値に戻ること'
        );
    }

    #[Test]
    #[DataProvider('invalidSalts')]
    public function constructor_rejects_invalid_salt(int $salt, string $expectedMessage): void
    {
        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches($expectedMessage);

        // Act
        Scrambler::fromSalt($salt);
    }

    /** @return array<string, array{0: int, 1: string}> */
    public static function invalidSalts(): array
    {
        // 32bit を超える salt は下位 32bit に切り詰められ、別の salt と同じ結果になってしまう
        return [
            'even' => [4, '/Salt must be odd/'],
            'negative odd' => [-1, '/Salt must be in \[1, 4294967295\]/'],
            'just above 2^32-1' => [0x100000001, '/Salt must be in \[1, 4294967295\]/'],
            'PHP_INT_MAX' => [PHP_INT_MAX, '/Salt must be in \[1, 4294967295\]/'],
        ];
    }

    #[Test]
    #[DataProvider('boundarySalts')]
    public function constructor_accepts_32bit_boundary_salt(int $salt): void
    {
        // Act
        $scrambler = Scrambler::fromSalt($salt);

        // Assert
        $this->assertSame(
            42,
            $scrambler->scramble($scrambler->scramble(42))->toInt(),
            "salt={$salt}（32bit の境界）でも生成でき involution が成立すること"
        );
    }

    /** @return array<string, array{0: int}> */
    public static function boundarySalts(): array
    {
        return [
            'minimum' => [1],
            'maximum' => [0xFFFFFFFF],
        ];
    }

    /** @param non-negative-int $n */
    #[Test]
    #[DataProvider('integers')]
    public function unscramble_returns_original_integer(int $n): void
    {
        // Arrange
        $encoded = (string) $this->scrambler->scramble($n);

        // Act
        $result = $this->scrambler->unscramble($encoded);

        // Assert
        $this->assertSame($n, $result, "エンコード済み文字列 {$encoded} から元の {$n} に戻ること");
    }

    #[Test]
    public function unscramble_decodes_with_the_scramblers_own_encoder(): void
    {
        // Arrange
        $scrambler = Scrambler::fromSalt(self::SALT, new ChecksumEncoder(new Base36Encoder));
        $encoded = (string) $scrambler->scramble(12345);

        // Act
        $result = $scrambler->unscramble($encoded);

        // Assert
        $this->assertSame(
            12345,
            $result,
            'ChecksumEncoder を設定した Scrambler は 19 文字の文字列をそのまま復元できること'
        );
    }

    #[Test]
    public function unscramble_rejects_non_canonical_string(): void
    {
        // Arrange
        $uppercased = strtoupper((string) $this->scrambler->scramble(42));

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->scrambler->unscramble($uppercased);
    }

    #[Test]
    public function unscramble_rejects_string_that_does_not_map_to_a_php_int(): void
    {
        // Arrange — 元の値の上位 half が 2^31 以上 = PHP_INT_MAX を超える。scramble(int) からは生成されない文字列
        $encoder = new Base36Encoder;
        $forged = (string) $this->scrambler->scramble(new ScrambledValue(0x80000000, 0, $encoder));

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid encoded ID.');

        // Act
        $this->scrambler->unscramble($forged);
    }
}
