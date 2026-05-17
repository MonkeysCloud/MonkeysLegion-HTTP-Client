<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\ClientConfig;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\Transport\CurlTransport;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Main HTTP client. Provides a fluent API for outbound HTTP
 * requests with configurable transport, middleware pipeline,
 * and connection pooling.
 *
 * Usage:
 *
 *   $client = new HttpClient(new ClientConfig(baseUrl: 'https://api.example.com'));
 *   $response = $client->get('/users', query: ['page' => 1]);
 *   $response = $client->post('/users', json: ['name' => 'Acme']);
 *   $response = $client->withToken($token)->get('/me');
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class HttpClient
{
    private readonly TransportInterface $transport;

    public function __construct(
        private readonly ClientConfig $config = new ClientConfig(),
        ?TransportInterface $transport = null,
    ) {
        $this->transport = $transport ?? new CurlTransport($this->config);
    }

    // ── Convenience Methods ────────────────────────────────────

    /**
     * Send a GET request.
     *
     * @param string                $url   URL path or absolute URL.
     * @param array<string, string> $query Query parameters.
     */
    public function get(string $url, array $query = []): HttpResponse
    {
        return $this->newRequest()->get($url, $query);
    }

    /**
     * Send a POST request with a JSON body.
     *
     * @param string               $url  URL path or absolute URL.
     * @param array<string, mixed> $json JSON body data.
     */
    public function post(string $url, array $json = []): HttpResponse
    {
        return $this->newRequest()->post($url, $json);
    }

    /**
     * Send a PUT request with a JSON body.
     *
     * @param string               $url  URL path or absolute URL.
     * @param array<string, mixed> $json JSON body data.
     */
    public function put(string $url, array $json = []): HttpResponse
    {
        return $this->newRequest()->put($url, $json);
    }

    /**
     * Send a PATCH request with a JSON body.
     *
     * @param string               $url  URL path or absolute URL.
     * @param array<string, mixed> $json JSON body data.
     */
    public function patch(string $url, array $json = []): HttpResponse
    {
        return $this->newRequest()->patch($url, $json);
    }

    /**
     * Send a DELETE request.
     *
     * @param string $url URL path or absolute URL.
     */
    public function delete(string $url): HttpResponse
    {
        return $this->newRequest()->delete($url);
    }

    /**
     * Send a HEAD request.
     *
     * @param string $url URL path or absolute URL.
     */
    public function head(string $url): HttpResponse
    {
        return $this->newRequest()->head($url);
    }

    // ── Fluent Builder ─────────────────────────────────────────

    /**
     * Start a new pending request with fluent configuration.
     *
     * @return PendingRequest
     */
    public function newRequest(): PendingRequest
    {
        return new PendingRequest($this->transport, $this->config);
    }

    /**
     * Set a Bearer token for the next request.
     */
    public function withToken(string $token): PendingRequest
    {
        return $this->newRequest()->withToken($token);
    }

    /**
     * Set Basic authentication for the next request.
     */
    public function withBasicAuth(string $username, string $password): PendingRequest
    {
        return $this->newRequest()->withBasicAuth($username, $password);
    }

    /**
     * Set a header for the next request.
     */
    public function withHeader(string $name, string $value): PendingRequest
    {
        return $this->newRequest()->withHeader($name, $value);
    }

    /**
     * Set multiple headers for the next request.
     *
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): PendingRequest
    {
        return $this->newRequest()->withHeaders($headers);
    }

    /**
     * Set a per-request timeout for the next request.
     */
    public function timeout(int $seconds): PendingRequest
    {
        return $this->newRequest()->timeout($seconds);
    }

    // ── Configuration Access ───────────────────────────────────

    /**
     * Get the underlying transport.
     */
    public function transport(): TransportInterface
    {
        return $this->transport;
    }

    /**
     * Get the client configuration.
     */
    public function config(): ClientConfig
    {
        return $this->config;
    }
}
