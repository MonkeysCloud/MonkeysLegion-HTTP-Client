<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Event;

use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Dispatched when a retry is attempted.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class RetryAttempted
{
    public function __construct(
        public RequestContext $request,
        public int $attempt,
        public int $delayMs,
        public ?int $statusCode = null,
        public ?\Throwable $exception = null,
    ) {}
}
