<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Retry;

use MonkeysLegion\HttpClient\Enum\BackoffStrategy;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Retry policy configuration. Defines when and how to retry
 * failed requests.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final readonly class RetryPolicy
{
    /**
     * @param int             $maxAttempts          Maximum retry attempts (0 = disabled).
     * @param BackoffStrategy $backoff              Backoff strategy.
     * @param int             $baseDelayMs          Base delay in milliseconds.
     * @param int             $maxDelayMs           Maximum delay cap in milliseconds.
     * @param list<int>       $retryableStatusCodes HTTP status codes to retry on.
     * @param bool            $retryOnTimeout       Whether to retry on timeout exceptions.
     * @param bool            $retryOnConnectionError Whether to retry on connection errors.
     */
    public function __construct(
        public int $maxAttempts = 3,
        public BackoffStrategy $backoff = BackoffStrategy::ExponentialJitter,
        public int $baseDelayMs = 100,
        public int $maxDelayMs = 5000,
        public array $retryableStatusCodes = [408, 425, 429, 500, 502, 503, 504],
        public bool $retryOnTimeout = true,
        public bool $retryOnConnectionError = true,
    ) {}

    /**
     * Whether a given status code should trigger a retry.
     */
    public function shouldRetryStatus(int $statusCode): bool
    {
        return in_array($statusCode, $this->retryableStatusCodes, true);
    }

    /**
     * Calculate delay for a given attempt.
     */
    public function delayForAttempt(int $attempt): int
    {
        return $this->backoff->delayMs($attempt, $this->baseDelayMs, $this->maxDelayMs);
    }
}
