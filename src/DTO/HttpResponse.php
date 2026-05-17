<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\DTO;

use JsonException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * HTTP response DTO with property hooks for convenient status
 * inspection and body decoding.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class HttpResponse
{
    /**
     * @param int                       $statusCode Response HTTP status code.
     * @param string                    $body       Raw response body.
     * @param array<string, string>     $headers    Response headers (name → value).
     * @param float                     $duration   Request duration in seconds.
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body,
        public readonly array $headers = [],
        public readonly float $duration = 0.0,
    ) {}

    // ── Status Helpers ─────────────────────────────────────────

    public bool $isOk {
        get => $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public bool $isRedirect {
        get => $this->statusCode >= 300 && $this->statusCode < 400;
    }

    public bool $isClientError {
        get => $this->statusCode >= 400 && $this->statusCode < 500;
    }

    public bool $isServerError {
        get => $this->statusCode >= 500 && $this->statusCode < 600;
    }

    public bool $isFailed {
        get => $this->statusCode >= 400;
    }

    // ── Body Helpers ───────────────────────────────────────────

    /**
     * Decode the body as JSON.
     *
     * @return array<string, mixed>
     *
     * @throws JsonException On invalid JSON.
     */
    public function json(): array
    {
        /** @var array<string, mixed> */
        return json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Get a single value from the JSON body using dot notation.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $data = $this->json();
        $keys = explode('.', $key);

        foreach ($keys as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return $default;
            }
            $data = $data[$segment];
        }

        return $data;
    }

    /**
     * Get a response header value.
     */
    public function header(string $name): ?string
    {
        $lower = strtolower($name);
        foreach ($this->headers as $k => $v) {
            if (strtolower($k) === $lower) {
                return $v;
            }
        }

        return null;
    }

    /**
     * Convert response to array representation.
     *
     * @return array{status: int, headers: array<string, string>, body: string, duration: float}
     */
    public function toArray(): array
    {
        return [
            'status'   => $this->statusCode,
            'headers'  => $this->headers,
            'body'     => $this->body,
            'duration' => $this->duration,
        ];
    }
}
