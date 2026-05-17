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
 * Ordered middleware pipeline. Wraps the base transport with
 * middleware layers executed in LIFO order (last piped = outermost).
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class MiddlewarePipeline implements TransportInterface
{
    /** @var list<HttpMiddlewareInterface> */
    private array $middleware = [];

    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Add a middleware to the pipeline.
     */
    public function pipe(HttpMiddlewareInterface $middleware): self
    {
        $this->middleware[] = $middleware;
        return $this;
    }

    /**
     * Add multiple middleware to the pipeline.
     *
     * @param list<HttpMiddlewareInterface> $middleware
     */
    public function pipeMany(array $middleware): self
    {
        foreach ($middleware as $m) {
            $this->middleware[] = $m;
        }
        return $this;
    }

    public function send(RequestContext $request): HttpResponse
    {
        $handler = $this->transport;

        // Build the chain in reverse (LIFO — last piped = outermost)
        foreach (array_reverse($this->middleware) as $mw) {
            $handler = new MiddlewareHandler($mw, $handler);
        }

        return $handler->send($request);
    }
}
