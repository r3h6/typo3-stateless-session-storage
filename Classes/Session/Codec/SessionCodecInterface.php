<?php

namespace R3H6\StatelessSessionStorage\Session\Codec;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag]
interface SessionCodecInterface
{
    public function encode(mixed $payload): string;
    public function decode(string $encoded): mixed;
}
