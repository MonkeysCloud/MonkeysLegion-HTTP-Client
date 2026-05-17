<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Transport;

use CurlHandle;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\ClientConfig;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Exception\ConnectionException;
use MonkeysLegion\HttpClient\Exception\TimeoutException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Production cURL transport with connection pooling, keep-alive,
 * TLS session reuse, and LRU eviction. Extracted and generalized
 * from apex's ConnectionPool pattern.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class CurlTransport implements TransportInterface
{
    /** @var array<string, CurlHandle> Pooled handles keyed by base URL. */
    private array $handles = [];

    // ── Timeout cURL error codes ───────────────────────────────
    private const int CURLE_OPERATION_TIMEDOUT = 28;

    public function __construct(
        private readonly ClientConfig $config = new ClientConfig(),
    ) {}

    public function send(RequestContext $request): HttpResponse
    {
        $ch = $this->acquireHandle($request->url);
        $responseHeaders = [];

        $timeout = is_int($request->options['timeout'] ?? null)
            ? $request->options['timeout']
            : $this->config->timeout;

        $connectTimeout = is_int($request->options['connectTimeout'] ?? null)
            ? $request->options['connectTimeout']
            : $this->config->connectTimeout;

        // Build header list
        $allHeaders = array_merge($this->config->defaultHeaders, $request->headers);
        $headerList = [];
        foreach ($allHeaders as $name => $value) {
            $headerList[] = "{$name}: {$value}";
        }

        $options = [
            CURLOPT_URL            => $request->url,
            CURLOPT_CUSTOMREQUEST  => $request->method->value,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headerList,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_FOLLOWLOCATION => $this->config->maxRedirects > 0,
            CURLOPT_MAXREDIRS      => $this->config->maxRedirects,
            CURLOPT_SSL_VERIFYPEER => $this->config->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->config->verifySsl ? 2 : 0,
            CURLOPT_USERAGENT      => $this->config->userAgent,
            CURLOPT_ENCODING       => '',
            CURLOPT_TCP_KEEPALIVE  => 1,
            CURLOPT_FORBID_REUSE   => false,
            CURLOPT_HEADERFUNCTION => function (CurlHandle $ch, string $line) use (&$responseHeaders): int {
                $trimmed = trim($line);
                if ($trimmed !== '' && str_contains($trimmed, ':')) {
                    $parts = explode(':', $trimmed, 2);
                    $responseHeaders[trim($parts[0])] = trim($parts[1]);
                }
                return strlen($line);
            },
        ];

        // Proxy
        if ($this->config->proxy !== null) {
            $options[CURLOPT_PROXY] = $this->config->proxy;
        }

        // Body
        if ($request->body !== null) {
            $options[CURLOPT_POSTFIELDS] = $request->body;
        }

        curl_setopt_array($ch, $options);

        $startTime = microtime(true);
        $responseBody = curl_exec($ch);
        $duration = microtime(true) - $startTime;

        if ($responseBody === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);

            if ($errno === self::CURLE_OPERATION_TIMEDOUT) {
                throw new TimeoutException(
                    message: "Request timed out after {$timeout}s — {$request->method->value} {$request->url}",
                    url: $request->url,
                    code: $errno,
                );
            }

            throw new ConnectionException(
                message: "cURL error [{$errno}]: {$error} — {$request->method->value} {$request->url}",
                url: $request->url,
                code: $errno,
            );
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        /** @var string $responseBody */
        return new HttpResponse(
            statusCode: $statusCode,
            body: $responseBody,
            headers: $responseHeaders,
            duration: $duration,
        );
    }

    /**
     * Get the number of pooled connections.
     */
    public function poolSize(): int
    {
        return count($this->handles);
    }

    /**
     * Close all pooled connections.
     */
    public function close(): void
    {
        foreach ($this->handles as $handle) {
            curl_close($handle);
        }
        $this->handles = [];
    }

    public function __destruct()
    {
        $this->close();
    }

    // ── Connection Pool ────────────────────────────────────────

    private function acquireHandle(string $url): CurlHandle
    {
        $baseUrl = $this->extractBaseUrl($url);

        if (isset($this->handles[$baseUrl])) {
            $handle = $this->handles[$baseUrl];
            curl_reset($handle);
            return $handle;
        }

        $handle = curl_init();
        if ($handle === false) {
            throw new ConnectionException(
                message: 'Failed to create cURL handle',
                url: $url,
            );
        }

        // LRU eviction
        if (count($this->handles) >= $this->config->poolSize) {
            $key = array_key_first($this->handles);
            if ($key !== null) {
                curl_close($this->handles[$key]);
                unset($this->handles[$key]);
            }
        }

        $this->handles[$baseUrl] = $handle;
        return $handle;
    }

    private function extractBaseUrl(string $url): string
    {
        $parts = parse_url($url);
        $scheme = is_string($parts['scheme'] ?? null) ? $parts['scheme'] : 'https';
        $host = is_string($parts['host'] ?? null) ? $parts['host'] : 'localhost';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        return "{$scheme}://{$host}{$port}";
    }
}
