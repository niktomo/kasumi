<?php

declare(strict_types=1);

namespace Kasumi;

/**
 * Encodes a 64-bit value (upper 32 bits + lower 32 bits) as a zero-padded base36 string (0-9a-z).
 *
 * Each 32-bit half is encoded independently and concatenated:
 *   upper (0–2^32-1) → 7 chars  (36^7 = 78,364,164,096 > 2^32-1 = 4,294,967,295)
 *   lower (0–2^32-1) → 7 chars
 *   total            → 14 chars
 *
 * Both halves fit in PHP_INT_MAX, so base_convert() (C implementation) can be used directly.
 * No bcmath or GMP required.
 */
final class Base36Encoder implements Encoder
{
    private const int HALF_LENGTH = 7;

    private const int MAX_HALF = 0xFFFFFFFF;

    #[\Override]
    public function encode(int $upper, int $lower): string
    {
        return str_pad(base_convert((string) $upper, 10, 36), self::HALF_LENGTH, '0', STR_PAD_LEFT)
             .str_pad(base_convert((string) $lower, 10, 36), self::HALF_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Only the canonical form produced by encode() is accepted: exactly 14 lowercase
     * base36 characters, each 7-character half no greater than 2^32 - 1.
     * Anything else (uppercase, other characters, wrong length, out-of-range halves)
     * would let several strings map to the same ID, so it is rejected.
     *
     * @return array{0: int, 1: int} [upper32, lower32]
     *
     * @throws \InvalidArgumentException if $s is not in canonical form
     */
    #[\Override]
    public function decode(string $s): array
    {
        if (preg_match('/\A[0-9a-z]{'.(self::HALF_LENGTH * 2).'}\z/', $s) !== 1) {
            throw new \InvalidArgumentException('Invalid encoded ID.');
        }

        $upper = intval(substr($s, 0, self::HALF_LENGTH), 36);
        $lower = intval(substr($s, self::HALF_LENGTH), 36);

        if ($upper > self::MAX_HALF || $lower > self::MAX_HALF) {
            throw new \InvalidArgumentException('Invalid encoded ID.');
        }

        return [$upper, $lower];
    }
}
