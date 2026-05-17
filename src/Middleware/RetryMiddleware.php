<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Middleware;

use MonkeysLegion\HttpClient\Contracts\HttpMiddlewareInterface;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Exception\ConnectionException;
use MonkeysLegion\HttpClient\Exception\TimeoutException;
use MonkeysLegion\HttpClient\Retry\RetryPolicy;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Retry middleware with configurable backoff strategy, retryable
 * status codes, and exception handling.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class RetryMiddleware implements HttpMiddlewareInterface
{
    public function __construct(
        private readonly RetryPolicy $policy = new RetryPolicy(),
    ) {}

    public function process(RequestContext $request, TransportInterface $next): HttpResponse
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt <= $this->policy->maxAttempts) {
            try {
                $response = $next->send($request);

                // Success or non-retryable status
                if (!$this->policy->shouldRetryStatus($response->statusCode) || $attempt >= $this->policy->maxAttempts) {
                    return $response;
                }

                // Check for Retry-After header
                $retryAfter = $response->header('Retry-After');
                if ($retryAfter !== null && is_numeric($retryAfter)) {
                    $delayMs = (int) ((float) $retryAfter * 1000);
                } else {
                    $delayMs = $this->policy->delayForAttempt($attempt + 1);
                }

                $this->sleep($delayMs);
                $attempt++;
            } catch (TimeoutException $e) {
                $lastException = $e;
                if (!$this->policy->retryOnTimeout || $attempt >= $this->policy->maxAttempts) {
                    throw $e;
                }

                $this->sleep($this->policy->delayForAttempt($attempt + 1));
                $attempt++;
            } catch (ConnectionException $e) {
                $lastException = $e;
                if (!$this->policy->retryOnConnectionError || $attempt >= $this->policy->maxAttempts) {
                    throw $e;
                }

                $this->sleep($this->policy->delayForAttempt($attempt + 1));
                $attempt++;
            }
        }

        // Should never reach here, but satisfy static analysis
        if ($lastException !== null) {
            throw $lastException;
        }

        // If we exhausted retries on status codes, return the last response
        return $next->send($request);
    }

    /**
     * Sleep for the given milliseconds.
     */
    private function sleep(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }
}
