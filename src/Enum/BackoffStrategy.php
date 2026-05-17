<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Enum;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Retry backoff strategies for the RetryMiddleware.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
enum BackoffStrategy: string
{
    case Constant           = 'constant';
    case Linear             = 'linear';
    case Exponential        = 'exponential';
    case ExponentialJitter  = 'exponential_jitter';

    /**
     * Calculate delay in milliseconds for the given attempt.
     *
     * @param int $attempt   Current attempt number (1-indexed).
     * @param int $baseDelay Base delay in milliseconds.
     * @param int $maxDelay  Maximum delay cap in milliseconds.
     */
    public function delayMs(int $attempt, int $baseDelay, int $maxDelay): int
    {
        $delay = match ($this) {
            self::Constant          => $baseDelay,
            self::Linear            => $baseDelay * $attempt,
            self::Exponential       => $baseDelay * (2 ** ($attempt - 1)),
            self::ExponentialJitter => (int) ($baseDelay * (2 ** ($attempt - 1)) * (0.5 + lcg_value() * 0.5)),
        };

        return min($delay, $maxDelay);
    }
}
