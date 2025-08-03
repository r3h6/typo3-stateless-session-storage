<?php

namespace R3H6\StatelessSessionStorage\Session\Codec;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsTaggedItem(priority: 80)]
final class Compressor implements SessionCodecInterface
{
    public function encode(mixed $payload): string
    {
        if (!extension_loaded('zlib')) {
            throw new \RuntimeException('Zlib extension is not loaded, cannot compress data.', 1633036803);
        }
        if (!is_string($payload)) {
            throw new \InvalidArgumentException('Payload must be a string for compression.', 1633036803);
        }
        return gzcompress($payload);
    }

    public function decode(string $encoded): mixed
    {
        $decoded = gzuncompress($encoded);
        if ($decoded === false) {
            throw new \RuntimeException('Failed to decompress gzipped data.', 1633036804);
        }
        return $decoded;
    }
}