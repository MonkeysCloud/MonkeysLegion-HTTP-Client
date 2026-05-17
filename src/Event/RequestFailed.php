<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Event;

use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Dispatched when an HTTP request fails (network error, timeout).
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class RequestFailed
{
    public function __construct(
        public RequestContext $request,
        public \Throwable $exception,
    ) {}
}
