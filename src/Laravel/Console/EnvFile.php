<?php

declare(strict_types=1);

namespace Kasumi\Laravel\Console;

/**
 * Reads and rewrites the KASUMI_SCRAMBLE_SALT line of a .env file's contents.
 */
final class EnvFile
{
    private const string LINE_PATTERN = '/^KASUMI_SCRAMBLE_SALT=.*$/m';

    public static function hasSalt(string $content): bool
    {
        return preg_match(self::LINE_PATTERN, $content) === 1;
    }

    /**
     * Returns $content with KASUMI_SCRAMBLE_SALT set to $salt: an existing line is replaced,
     * otherwise one line is appended. Other lines are left untouched.
     */
    public static function withSalt(string $content, int $salt): string
    {
        $line = 'KASUMI_SCRAMBLE_SALT='.$salt;

        if (self::hasSalt($content)) {
            return preg_replace(self::LINE_PATTERN, $line, $content)
                ?? throw new \RuntimeException('Failed to update KASUMI_SCRAMBLE_SALT.');
        }

        $separator = ($content === '' || str_ends_with($content, "\n")) ? '' : "\n";

        return $content.$separator.$line."\n";
    }
}
