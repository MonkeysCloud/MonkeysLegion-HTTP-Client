<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Event;

use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Dispatched before an HTTP request is sent.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class RequestSending
{
    public function __construct(
        public RequestContext $request,
    ) {}
}
