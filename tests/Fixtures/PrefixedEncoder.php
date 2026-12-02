<?php

declare(strict_types=1);

namespace Kasumi\Tests\Fixtures;

use Kasumi\Base36Encoder;
use Kasumi\Encoder;

/**
 * コンストラクタに依存を持つ利用者定義のエンコーダ（コンテナ経由で解決されることの確認用）。
 */
final readonly class PrefixedEncoder implements Encoder
{
    public function __construct(private Base36Encoder $inner) {}

    #[\Override]
    public function encode(int $upper, int $lower): string
    {
        return 'u'.$this->inner->encode($upper, $lower);
    }

    #[\Override]
    public function decode(string $s): array
    {
        if (! str_starts_with($s, 'u')) {
            throw new \InvalidArgumentException('Invalid encoded ID.');
        }

        return $this->inner->decode(substr($s, 1));
    }
}
