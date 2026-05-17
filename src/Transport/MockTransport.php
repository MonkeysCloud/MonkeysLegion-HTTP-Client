<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Transport;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Mock transport for testing. Queues responses and records
 * requests for assertion. No network I/O.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class MockTransport implements TransportInterface
{
    /** @var list<HttpResponse> */
    private array $queue = [];

    /** @var list<RequestContext> */
    private array $history = [];

    /**
     * Queue a response to return on the next send() call.
     */
    public function enqueue(HttpResponse $response): self
    {
        $this->queue[] = $response;
        return $this;
    }

    /**
     * Queue multiple responses.
     *
     * @param list<HttpResponse> $responses
     */
    public function enqueueMany(array $responses): self
    {
        foreach ($responses as $response) {
            $this->queue[] = $response;
        }
        return $this;
    }

    /**
     * Queue a simple JSON response.
     *
     * @param array<string, mixed> $data
     */
    public function enqueueJson(array $data, int $statusCode = 200): self
    {
        $this->queue[] = new HttpResponse(
            statusCode: $statusCode,
            body: json_encode($data, JSON_THROW_ON_ERROR),
            headers: ['Content-Type' => 'application/json'],
        );
        return $this;
    }

    public function send(RequestContext $request): HttpResponse
    {
        $this->history[] = $request;

        if ($this->queue === []) {
            return new HttpResponse(
                statusCode: 200,
                body: '',
                headers: [],
            );
        }

        return array_shift($this->queue);
    }

    // ── Assertion Helpers ──────────────────────────────────────

    /**
     * Get the full request history.
     *
     * @return list<RequestContext>
     */
    public function history(): array
    {
        return $this->history;
    }

    /**
     * Get the last recorded request.
     */
    public function lastRequest(): ?RequestContext
    {
        $count = count($this->history);
        return $count > 0 ? $this->history[$count - 1] : null;
    }

    /**
     * Get the number of requests made.
     */
    public function requestCount(): int
    {
        return count($this->history);
    }

    /**
     * Assert that a request was made to the given URL.
     */
    public function assertSent(string $url): bool
    {
        foreach ($this->history as $request) {
            if (str_contains($request->url, $url)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Assert that no requests were made.
     */
    public function assertNothingSent(): bool
    {
        return $this->history === [];
    }

    /**
     * Reset both the queue and history.
     */
    public function reset(): void
    {
        $this->queue = [];
        $this->history = [];
    }
}
