<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Event;

use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Dispatched after an HTTP response is received.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class ResponseReceived
{
    public function __construct(
        public RequestContext $request,
        public HttpResponse $response,
    ) {}
}
