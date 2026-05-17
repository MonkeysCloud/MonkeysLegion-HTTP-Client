<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Async;

use MonkeysLegion\HttpClient\DTO\HttpResponse;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Minimal promise contract for async HTTP operations.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface PromiseInterface
{
    /**
     * Register a success callback.
     *
     * @param callable(HttpResponse): void $onFulfilled
     */
    public function then(callable $onFulfilled): self;

    /**
     * Register a failure callback.
     *
     * @param callable(\Throwable): void $onRejected
     */
    public function catch(callable $onRejected): self;

    /**
     * Block until the promise resolves and return the response.
     */
    public function wait(): HttpResponse;
}
