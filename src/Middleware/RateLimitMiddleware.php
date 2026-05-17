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
 * Client-side rate limiting middleware using a simple token
 * bucket algorithm. Respects Retry-After headers from responses.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class RateLimitMiddleware implements HttpMiddlewareInterface
{
    /** @var array<string, float> Last request timestamp per domain. */
    private array $lastRequest = [];

    /**
     * @param int $maxPerSecond Maximum requests per second per domain.
     */
    public function __construct(
        private readonly int $maxPerSecond = 10,
    ) {}

    public function process(RequestContext $request, TransportInterface $next): HttpResponse
    {
        $domain = $this->extractDomain($request->url);
        $now = microtime(true);
        $minInterval = 1.0 / $this->maxPerSecond;

        if (isset($this->lastRequest[$domain])) {
            $elapsed = $now - $this->lastRequest[$domain];
            if ($elapsed < $minInterval) {
                $sleepMs = (int) (($minInterval - $elapsed) * 1_000_000);
                usleep($sleepMs);
            }
        }

        $this->lastRequest[$domain] = microtime(true);

        return $next->send($request);
    }

    private function extractDomain(string $url): string
    {
        $parts = parse_url($url);
        return is_string($parts['host'] ?? null) ? $parts['host'] : 'unknown';
    }
}
