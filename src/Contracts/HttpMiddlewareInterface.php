<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Contracts;

use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Outbound HTTP middleware contract. Distinct from PSR-15 (inbound).
 * Middleware can inspect/modify the request, delegate to the next
 * handler, and inspect/modify the response.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface HttpMiddlewareInterface
{
    /**
     * Process the outbound request.
     *
     * @param RequestContext     $request The outbound request context.
     * @param TransportInterface $next    The next handler in the chain.
     *
     * @return HttpResponse
     */
    public function process(RequestContext $request, TransportInterface $next): HttpResponse;
}
