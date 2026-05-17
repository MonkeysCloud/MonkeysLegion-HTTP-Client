<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Middleware;

use MonkeysLegion\HttpClient\Contracts\HttpMiddlewareInterface;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * PSR-3 request/response logging middleware. Logs outbound
 * requests and their responses with configurable log levels
 * and body truncation.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class LoggingMiddleware implements HttpMiddlewareInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly string $level = LogLevel::DEBUG,
        private readonly int $bodyLimit = 1024,
    ) {}

    public function process(RequestContext $request, TransportInterface $next): HttpResponse
    {
        $this->logger->log($this->level, "HTTP → {$request->method->value} {$request->url}", [
            'headers' => $this->sanitizeHeaders($request->headers),
            'body'    => $this->truncate($request->body),
        ]);

        $response = $next->send($request);

        $this->logger->log($this->level, "HTTP ← {$response->statusCode} ({$this->formatDuration($response->duration)})", [
            'status'   => $response->statusCode,
            'duration' => $response->duration,
            'body'     => $this->truncate($response->body),
        ]);

        return $response;
    }

    private function truncate(?string $body): ?string
    {
        if ($body === null || strlen($body) <= $this->bodyLimit) {
            return $body;
        }

        return substr($body, 0, $this->bodyLimit) . '…[truncated]';
    }

    /**
     * Redact sensitive headers.
     *
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitive = ['authorization', 'cookie', 'x-api-key', 'x-secret'];
        $result = [];

        foreach ($headers as $name => $value) {
            $lower = strtolower($name);
            $result[$name] = in_array($lower, $sensitive, true) ? '***REDACTED***' : $value;
        }

        return $result;
    }

    private function formatDuration(float $seconds): string
    {
        if ($seconds < 1.0) {
            return round($seconds * 1000) . 'ms';
        }

        return round($seconds, 2) . 's';
    }
}
