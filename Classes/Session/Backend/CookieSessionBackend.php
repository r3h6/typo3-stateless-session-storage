<?php

namespace R3H6\StatelessSessionStorage\Session\Backend;

use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerAwareInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Security\Cryptography\HashService;
use TYPO3\CMS\Core\Session\Backend\SessionBackendInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use R3H6\StatelessSessionStorage\Session\Codec\SessionCodecInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TYPO3\CMS\Core\Session\Backend\Exception\SessionNotFoundException;
use R3H6\StatelessSessionStorage\Security\Cryptography\SecureEncryptor;
use TYPO3\CMS\Core\Session\Backend\Exception\SessionNotUpdatedException;

#[Autoconfigure(public: true)]
final class CookieSessionBackend implements SessionBackendInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const CHUNK_SIZE = 3000;

    private array $defaultConfiguration = [
        'cookieName' => 'typo3-session-storage',
        'cookiePath' => '/',
        'cookieDomain' => '',
        'cookieSecure' => true,
        'cookieHttpOnly' => true,
        'cookieSameSite' => 'Strict',
    ];
    private array $data;
    private array $configuration = [];

    public function __construct(
        #[AutowireIterator(SessionCodecInterface::class)]
        private readonly iterable $codecs,
    ) {
    }

    public function initialize(string $identifier, array $configuration)
    {
        $this->configuration = array_merge($this->defaultConfiguration, $configuration);
        $this->data = $this->readCookie();
    }

    public function validateConfiguration()
    {
        return true;
    }

    public function getAll(): array
    {
        return $this->data;
    }

    public function get(string $sessionId): array
    {
        $sessionData = $this->data[$sessionId] ?? null;
        if ($sessionData === null) {
            throw new SessionNotFoundException('The session with identifier ' . $sessionId . ' was not found ', 1633036800);
        }
        return $sessionData;
    }

    public function remove(string $sessionId): bool
    {
        unset($this->data[$sessionId]);
        $this->writeCookie();
        return true;
    }

    public function set(string $sessionId, array $sessionData): array
    {
        $sessionData['ses_tstamp'] = $GLOBALS['EXEC_TIME'] ?? time();
        // $sessionData['ses_iplock'] = GeneralUtility::getIndpEnv('REMOTE_ADDR');
        $this->data[$sessionId] = $sessionData;
        $this->writeCookie();
        return $sessionData;
    }

    public function update(string $sessionId, array $sessionData): array
    {
        try {
            $sessionData = array_merge($this->get($sessionId), $sessionData);
        } catch (SessionNotFoundException $e) {
            throw new SessionNotUpdatedException('Cannot update non-existing record', 1753998265509, $e);
        }
        return $this->set($sessionId, $sessionData);
    }

    public function collectGarbage(int $maximumLifetime, int $maximumAnonymousLifetime = 0) { }

    private function readCookie(): array
    {
        $data = '';
        $cookieName = $this->configuration['cookieName'];
        $i = 0;
        while (isset($_COOKIE[$cookieName . $i])) {
            $data .= $_COOKIE[$cookieName . $i];
            $i++;
        }

        return $data ? $this->decodeData($data) : [];
    }

    private function writeCookie(): void
    {
        $cookieName = $this->configuration['cookieName'];
        $encodedData = $this->encodeData($this->data);
        $chunks = str_split($encodedData, self::CHUNK_SIZE);
        foreach ($chunks as $index => $chunk) {
            setcookie(
                $cookieName . $index,
                $chunk,
                [
                    'path' => $this->configuration['cookiePath'],
                    'domain' => $this->configuration['cookieDomain'],
                    'secure' => $this->configuration['cookieSecure'],
                    'httponly' => $this->configuration['cookieHttpOnly'],
                    'samesite' => $this->configuration['cookieSameSite'],
                ]
            );
        }
        if (isset($index)) {
            while (isset($_COOKIE[$cookieName . ++$index])) {
                setcookie($cookieName . $index, '', time() - 3600);
                unset($_COOKIE[$cookieName . $index]);
            }
        }
    }

    private function encodeData (array $data): string
    {
        $codecs = iterator_to_array($this->codecs);
        foreach ($codecs as $codec) {
            $this->logger->debug('Encoding data', [
                'codec' => get_class($codec),
                'data' => $data,
            ]);
            $data = $codec->encode($data);
        }
        return $data;
    }

    private function decodeData(string $data): array
    {
        $codecs = array_reverse(iterator_to_array($this->codecs));
        foreach ($codecs as $codec) {
            $this->logger->debug('Decoding data', [
                'codec' => get_class($codec),
                'data' => $data,
            ]);
            $data = $codec->decode($data);
        }
        return $data;
    }
}