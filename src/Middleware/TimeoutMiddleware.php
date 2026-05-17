<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Middleware;

use MonkeysLegion\HttpClient\Contracts\HttpMiddlewareInterface;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Per-request timeout override middleware. Injects timeout
 * options into the request context if not already set.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TimeoutMiddleware implements HttpMiddlewareInterface
{
    public function __construct(
        private readonly int $timeout = 30,
        private readonly int $connectTimeout = 5,
    ) {}

    public function process(RequestContext $request, TransportInterface $next): HttpResponse
    {
        $options = [];

        if (!isset($request->options['timeout'])) {
            $options['timeout'] = $this->timeout;
        }

        if (!isset($request->options['connectTimeout'])) {
            $options['connectTimeout'] = $this->connectTimeout;
        }

        if ($options !== []) {
            $request = $request->withOptions($options);
        }

        return $next->send($request);
    }
}
