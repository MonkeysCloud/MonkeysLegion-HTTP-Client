<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\DTO;

use MonkeysLegion\HttpClient\Enum\HttpMethod;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Immutable request context passed through the middleware pipeline
 * and to the transport layer. Carries all state for a single request.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class RequestContext
{
    /**
     * @param HttpMethod              $method   HTTP method.
     * @param string                  $url      Fully-qualified URL.
     * @param array<string, string>   $headers  Request headers.
     * @param string|null             $body     Raw request body.
     * @param array<string, mixed>    $options  Transport-level options.
     * @param array<string, mixed>    $metadata Arbitrary metadata for middleware.
     */
    public function __construct(
        public HttpMethod $method,
        public string $url,
        public array $headers = [],
        public ?string $body = null,
        public array $options = [],
        public array $metadata = [],
    ) {}

    /**
     * Create a new context with additional/replaced headers.
     *
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): self
    {
        return new self(
            method: $this->method,
            url: $this->url,
            headers: array_merge($this->headers, $headers),
            body: $this->body,
            options: $this->options,
            metadata: $this->metadata,
        );
    }

    /**
     * Create a new context with a replaced body.
     */
    public function withBody(?string $body): self
    {
        return new self(
            method: $this->method,
            url: $this->url,
            headers: $this->headers,
            body: $body,
            options: $this->options,
            metadata: $this->metadata,
        );
    }

    /**
     * Create a new context with additional metadata.
     *
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return new self(
            method: $this->method,
            url: $this->url,
            headers: $this->headers,
            body: $this->body,
            options: $this->options,
            metadata: array_merge($this->metadata, $metadata),
        );
    }

    /**
     * Create a new context with additional options.
     *
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): self
    {
        return new self(
            method: $this->method,
            url: $this->url,
            headers: $this->headers,
            body: $this->body,
            options: array_merge($this->options, $options),
            metadata: $this->metadata,
        );
    }
}
