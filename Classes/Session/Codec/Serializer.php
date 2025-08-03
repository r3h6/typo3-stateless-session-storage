<?php

namespace R3H6\StatelessSessionStorage\Session\Codec;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsTaggedItem(priority: 100)]
final class Serializer implements SessionCodecInterface
{
    public function encode(mixed $payload): string
    {
        return serialize($payload);
    }

    public function decode(string $encoded): mixed
    {
        return unserialize($encoded);
    }
}