<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Provider;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\ClientConfig;
use MonkeysLegion\HttpClient\HttpClient;
use MonkeysLegion\HttpClient\Transport\CurlTransport;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * DI service provider. Registers HttpClient, TransportInterface,
 * and ClientConfig from environment configuration.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class HttpClientProvider
{
    /**
     * Build a ClientConfig from environment variables.
     */
    public static function createConfig(): ClientConfig
    {
        return new ClientConfig(
            timeout: (int) self::env('HTTP_CLIENT_TIMEOUT', '30'),
            connectTimeout: (int) self::env('HTTP_CLIENT_CONNECT_TIMEOUT', '5'),
            maxRedirects: (int) self::env('HTTP_CLIENT_MAX_REDIRECTS', '5'),
            verifySsl: self::env('HTTP_CLIENT_VERIFY_SSL', 'true') === 'true',
            userAgent: self::env('HTTP_CLIENT_USER_AGENT', 'MonkeysLegion/2.0'),
            poolSize: (int) self::env('HTTP_CLIENT_POOL_SIZE', '10'),
            throwOnError: self::env('HTTP_CLIENT_THROW_ON_ERROR', 'false') === 'true',
        );
    }

    /**
     * Build a fully-configured HttpClient.
     */
    public static function createClient(?ClientConfig $config = null): HttpClient
    {
        $config ??= self::createConfig();
        $transport = new CurlTransport($config);

        return new HttpClient($config, $transport);
    }

    /**
     * Get bindings map for DI container registration.
     *
     * @return array<class-string, callable(): object>
     */
    public static function bindings(): array
    {
        $config = self::createConfig();
        $transport = new CurlTransport($config);
        $client = new HttpClient($config, $transport);

        return [
            ClientConfig::class       => static fn(): ClientConfig => $config,
            TransportInterface::class => static fn(): TransportInterface => $transport,
            HttpClient::class         => static fn(): HttpClient => $client,
        ];
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }
}
