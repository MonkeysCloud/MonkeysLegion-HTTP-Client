<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\DTO;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Immutable client configuration. Shared across all requests
 * unless overridden per-request via PendingRequest.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class ClientConfig
{
    /**
     * @param string                    $baseUrl         Base URL prepended to relative paths.
     * @param int                       $timeout         Total request timeout in seconds.
     * @param int                       $connectTimeout  Connection timeout in seconds.
     * @param int                       $maxRedirects    Maximum redirects to follow. 0 = disabled.
     * @param bool                      $verifySsl       Whether to verify SSL certificates.
     * @param string|null               $proxy           Proxy URL (e.g., "socks5://127.0.0.1:1080").
     * @param array<string, string>     $defaultHeaders  Headers sent with every request.
     * @param string                    $userAgent       User-Agent string.
     * @param int                       $poolSize        Max pooled cURL handles.
     * @param bool                      $throwOnError    Throw RequestException on 4xx/5xx.
     */
    public function __construct(
        public string $baseUrl = '',
        public int $timeout = 30,
        public int $connectTimeout = 5,
        public int $maxRedirects = 5,
        public bool $verifySsl = true,
        public ?string $proxy = null,
        public array $defaultHeaders = [],
        public string $userAgent = 'MonkeysLegion-HttpClient/1.0',
        public int $poolSize = 10,
        public bool $throwOnError = false,
    ) {}

    /**
     * Create a new config with overridden values.
     *
     * @param array<string, mixed> $overrides
     */
    public function merge(array $overrides): self
    {
        return new self(
            baseUrl: is_string($overrides['baseUrl'] ?? null) ? $overrides['baseUrl'] : $this->baseUrl,
            timeout: is_int($overrides['timeout'] ?? null) ? $overrides['timeout'] : $this->timeout,
            connectTimeout: is_int($overrides['connectTimeout'] ?? null) ? $overrides['connectTimeout'] : $this->connectTimeout,
            maxRedirects: is_int($overrides['maxRedirects'] ?? null) ? $overrides['maxRedirects'] : $this->maxRedirects,
            verifySsl: is_bool($overrides['verifySsl'] ?? null) ? $overrides['verifySsl'] : $this->verifySsl,
            proxy: array_key_exists('proxy', $overrides) ? (is_string($overrides['proxy']) ? $overrides['proxy'] : null) : $this->proxy,
            defaultHeaders: self::resolveHeaders($overrides, $this->defaultHeaders),
            userAgent: is_string($overrides['userAgent'] ?? null) ? $overrides['userAgent'] : $this->userAgent,
            poolSize: is_int($overrides['poolSize'] ?? null) ? $overrides['poolSize'] : $this->poolSize,
            throwOnError: is_bool($overrides['throwOnError'] ?? null) ? $overrides['throwOnError'] : $this->throwOnError,
        );
    }

    /**
     * Safely resolve defaultHeaders from mixed overrides.
     *
     * @param array<string, mixed>  $overrides
     * @param array<string, string> $fallback
     *
     * @return array<string, string>
     */
    private static function resolveHeaders(array $overrides, array $fallback): array
    {
        if (!isset($overrides['defaultHeaders']) || !is_array($overrides['defaultHeaders'])) {
            return $fallback;
        }

        $result = [];
        foreach ($overrides['defaultHeaders'] as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
