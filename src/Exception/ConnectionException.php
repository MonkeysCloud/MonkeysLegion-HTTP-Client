<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Exception;

use RuntimeException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Thrown when a network-level error occurs (DNS failure,
 * connection refused, SSL handshake error, etc.).
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
class ConnectionException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $url = '',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
