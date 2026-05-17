<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Exception;

use MonkeysLegion\HttpClient\DTO\HttpResponse;
use RuntimeException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Thrown when an HTTP 4xx/5xx response is received and
 * throwOnError is enabled. Contains the full response
 * for inspection.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
class RequestException extends RuntimeException
{
    public function __construct(
        public readonly HttpResponse $response,
        string $message = '',
        ?\Throwable $previous = null,
    ) {
        if ($message === '') {
            $message = "HTTP request returned status {$response->statusCode}";
        }

        parent::__construct($message, $response->statusCode, $previous);
    }

    /**
     * Create from a response object.
     */
    public static function fromResponse(HttpResponse $response): self
    {
        return new self($response);
    }
}
