<?php

namespace R3H6\StatelessSessionStorage\Session\Codec;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsTaggedItem(priority: 60)]
final class Encryptor implements SessionCodecInterface
{
    public function encode(mixed $payload): string
    {
        if (!extension_loaded('sodium')) {
            throw new \RuntimeException('Sodium extension is not loaded, cannot encrypt data.', 1633036801);
        }
        if (!is_string($payload)) {
            throw new \InvalidArgumentException('Payload must be a string for encryption.', 1633036802);
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($payload, $nonce, $this->getKey());
        $encoded = $nonce . $ciphertext;
        return $encoded;
    }

    public function decode(string $encoded): mixed
    {
        $nonce = substr($encoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($encoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $decoded = sodium_crypto_secretbox_open($ciphertext, $nonce, $this->getKey());
        if ($decoded === false) {
            throw new \RuntimeException('Failed to decrypt data.', 1633036803);
        }
        return $decoded;
    }

    private function getKey(): string
    {
        $masterKey = hash('sha256', $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'], true); // 32 bytes
        $context = str_pad(substr('sessv1.0', 0, 8), 8, "\0");
        return sodium_crypto_kdf_derive_from_key(
            SODIUM_CRYPTO_SECRETBOX_KEYBYTES, // length: 32
            1,                                // subkey ID
            $context,
            $masterKey
        );
    }
}