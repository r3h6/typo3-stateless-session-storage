<?php

namespace R3H6\StatelessSessionStorage\Session\Codec;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsTaggedItem(priority: 40)]
final class Transport implements SessionCodecInterface
{
    public function encode(mixed $payload): string
    {
        if (!is_string($payload)) {
            throw new \InvalidArgumentException('Payload must be a string for transport encoding.', 1633036804);
        }
        return base64_encode($payload);
    }

    public function decode(string $encoded): mixed
    {
        $decoded = base64_decode($encoded);
        if ($decoded === false) {
            throw new \RuntimeException('Failed to decode base64 encoded data.', 1633036805);
        }
        return $decoded;
    }
}