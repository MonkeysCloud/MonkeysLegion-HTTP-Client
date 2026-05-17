<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Pipeline;

use MonkeysLegion\HttpClient\Contracts\HttpMiddlewareInterface;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Internal handler that pairs a middleware with the next transport
 * in the chain. Used by MiddlewarePipeline.
 *
 * @internal
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class MiddlewareHandler implements TransportInterface
{
    public function __construct(
        private HttpMiddlewareInterface $middleware,
        private TransportInterface $next,
    ) {}

    public function send(RequestContext $request): HttpResponse
    {
        return $this->middleware->process($request, $this->next);
    }
}
