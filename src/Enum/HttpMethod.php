<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Enum;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Standard HTTP methods as a backed enum.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
enum HttpMethod: string
{
    case GET     = 'GET';
    case POST    = 'POST';
    case PUT     = 'PUT';
    case PATCH   = 'PATCH';
    case DELETE  = 'DELETE';
    case HEAD    = 'HEAD';
    case OPTIONS = 'OPTIONS';

    /**
     * Whether this method typically carries a request body.
     */
    public function hasBody(): bool
    {
        return match ($this) {
            self::POST, self::PUT, self::PATCH => true,
            default => false,
        };
    }

    /**
     * Whether this method is idempotent per HTTP spec.
     */
    public function isIdempotent(): bool
    {
        return match ($this) {
            self::POST => false,
            default => true,
        };
    }
}
