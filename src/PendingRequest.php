<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\ClientConfig;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Enum\HttpMethod;
use MonkeysLegion\HttpClient\Exception\RequestException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Fluent request builder. Collects headers, body, query params,
 * and options before delegating to the transport layer.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class PendingRequest
{
    /** @var array<string, string> */
    private array $headers = [];

    /** @var array<string, string> */
    private array $query = [];

    /** @var array<string, mixed> */
    private array $options = [];

    /** @var array<string, mixed> */
    private array $metadata = [];

    private ?string $body = null;

    public function __construct(
        private readonly TransportInterface $transport,
        private readonly ClientConfig $config,
    ) {}

    // ── Headers ────────────────────────────────────────────────

    /**
     * Set a single header.
     */
    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Set multiple headers.
     *
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    /**
     * Set a Bearer token.
     */
    public function withToken(string $token): self
    {
        $this->headers['Authorization'] = "Bearer {$token}";
        return $this;
    }

    /**
     * Set Basic authentication.
     */
    public function withBasicAuth(string $username, string $password): self
    {
        $this->headers['Authorization'] = 'Basic ' . base64_encode("{$username}:{$password}");
        return $this;
    }

    /**
     * Set an Accept header.
     */
    public function accept(string $contentType): self
    {
        $this->headers['Accept'] = $contentType;
        return $this;
    }

    /**
     * Set the Content-Type header.
     */
    public function contentType(string $contentType): self
    {
        $this->headers['Content-Type'] = $contentType;
        return $this;
    }

    // ── Body ───────────────────────────────────────────────────

    /**
     * Set a JSON request body.
     *
     * @param array<string, mixed> $data
     */
    public function withJson(array $data): self
    {
        $this->headers['Content-Type'] = 'application/json';
        $this->headers['Accept'] ??= 'application/json';
        $this->body = json_encode($data, JSON_THROW_ON_ERROR);
        return $this;
    }

    /**
     * Set a form-encoded body.
     *
     * @param array<string, string> $data
     */
    public function asForm(array $data): self
    {
        $this->headers['Content-Type'] = 'application/x-www-form-urlencoded';
        $this->body = http_build_query($data);
        return $this;
    }

    /**
     * Set a raw body string.
     */
    public function withBody(string $body, string $contentType = 'application/octet-stream'): self
    {
        $this->headers['Content-Type'] = $contentType;
        $this->body = $body;
        return $this;
    }

    // ── Query ──────────────────────────────────────────────────

    /**
     * Set query parameters.
     *
     * @param array<string, string> $query
     */
    public function withQuery(array $query): self
    {
        $this->query = array_merge($this->query, $query);
        return $this;
    }

    // ── Options ────────────────────────────────────────────────

    /**
     * Set a per-request timeout override.
     */
    public function timeout(int $seconds): self
    {
        $this->options['timeout'] = $seconds;
        return $this;
    }

    /**
     * Set a per-request connect timeout override.
     */
    public function connectTimeout(int $seconds): self
    {
        $this->options['connectTimeout'] = $seconds;
        return $this;
    }

    /**
     * Attach arbitrary metadata for middleware consumption.
     *
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        $this->metadata = array_merge($this->metadata, $metadata);
        return $this;
    }

    // ── HTTP Methods ───────────────────────────────────────────

    /**
     * Send a GET request.
     *
     * @param array<string, string> $query Optional query parameters.
     */
    public function get(string $url, array $query = []): HttpResponse
    {
        if ($query !== []) {
            $this->withQuery($query);
        }
        return $this->send(HttpMethod::GET, $url);
    }

    /**
     * Send a POST request.
     *
     * @param array<string, mixed> $data Optional JSON body.
     */
    public function post(string $url, array $data = []): HttpResponse
    {
        if ($data !== []) {
            $this->withJson($data);
        }
        return $this->send(HttpMethod::POST, $url);
    }

    /**
     * Send a PUT request.
     *
     * @param array<string, mixed> $data Optional JSON body.
     */
    public function put(string $url, array $data = []): HttpResponse
    {
        if ($data !== []) {
            $this->withJson($data);
        }
        return $this->send(HttpMethod::PUT, $url);
    }

    /**
     * Send a PATCH request.
     *
     * @param array<string, mixed> $data Optional JSON body.
     */
    public function patch(string $url, array $data = []): HttpResponse
    {
        if ($data !== []) {
            $this->withJson($data);
        }
        return $this->send(HttpMethod::PATCH, $url);
    }

    /**
     * Send a DELETE request.
     */
    public function delete(string $url): HttpResponse
    {
        return $this->send(HttpMethod::DELETE, $url);
    }

    /**
     * Send a HEAD request.
     */
    public function head(string $url): HttpResponse
    {
        return $this->send(HttpMethod::HEAD, $url);
    }

    /**
     * Send a request with an explicit method.
     */
    public function send(HttpMethod $method, string $url): HttpResponse
    {
        $fullUrl = $this->buildUrl($url);

        $context = new RequestContext(
            method: $method,
            url: $fullUrl,
            headers: $this->headers,
            body: $this->body,
            options: $this->options,
            metadata: $this->metadata,
        );

        $response = $this->transport->send($context);

        if ($this->config->throwOnError && $response->isFailed) {
            throw RequestException::fromResponse($response);
        }

        return $response;
    }

    // ── Internal ───────────────────────────────────────────────

    private function buildUrl(string $url): string
    {
        // Absolute URLs pass through
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $this->appendQuery($url);
        }

        // Relative URLs get the base prepended
        $base = rtrim($this->config->baseUrl, '/');
        $path = ltrim($url, '/');
        $full = $base !== '' ? "{$base}/{$path}" : $path;

        return $this->appendQuery($full);
    }

    private function appendQuery(string $url): string
    {
        if ($this->query === []) {
            return $url;
        }

        $separator = str_contains($url, '?') ? '&' : '?';
        return $url . $separator . http_build_query($this->query);
    }
}
