<?php

declare(strict_types=1);

namespace Kasumi\Laravel;

use Kasumi\Encoder;

/**
 * Validates raw values read from config/kasumi.php.
 */
final class KasumiConfig
{
    /**
     * @throws \RuntimeException if the salt is not set (0 — the value of an unset (int) env() — or not an integer)
     */
    public static function salt(mixed $value): int
    {
        if (! is_int($value) || $value === 0) {
            throw new \RuntimeException(
                'KASUMI_SCRAMBLE_SALT is not set. Run: php artisan kasumi:salt:generate'
            );
        }

        return $value;
    }

    /**
     * @return class-string<Encoder>
     *
     * @throws \RuntimeException if $value is not the name of a class implementing Encoder
     */
    public static function encoderClass(mixed $value): string
    {
        if (! is_string($value) || ! is_a($value, Encoder::class, true)) {
            $given = is_string($value) ? $value : get_debug_type($value);

            throw new \RuntimeException("kasumi.encoder [{$given}] must implement ".Encoder::class.'.');
        }

        return $value;
    }
}
