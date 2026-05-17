<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Middleware;

use Closure;
use MonkeysLegion\HttpClient\Contracts\HttpMiddlewareInterface;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Automatic authentication injection middleware. Supports Bearer
 * token, Basic auth, API key (header or query), and custom callbacks.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class AuthMiddleware implements HttpMiddlewareInterface
{
    private function __construct(
        private readonly string $type,
        private readonly string $value,
        private readonly string $headerName,
        /** @var (Closure(RequestContext): RequestContext)|null */
        private readonly ?Closure $callback,
    ) {}

    /**
     * Create a Bearer token authenticator.
     */
    public static function bearer(string $token): self
    {
        return new self(
            type: 'bearer',
            value: $token,
            headerName: 'Authorization',
            callback: null,
        );
    }

    /**
     * Create a Basic auth authenticator.
     */
    public static function basic(string $username, string $password): self
    {
        return new self(
            type: 'basic',
            value: base64_encode("{$username}:{$password}"),
            headerName: 'Authorization',
            callback: null,
        );
    }

    /**
     * Create an API key authenticator (sent as a header).
     */
    public static function apiKey(string $key, string $headerName = 'X-API-Key'): self
    {
        return new self(
            type: 'api_key',
            value: $key,
            headerName: $headerName,
            callback: null,
        );
    }

    /**
     * Create a custom authenticator using a callback.
     *
     * @param Closure(RequestContext): RequestContext $callback
     */
    public static function custom(Closure $callback): self
    {
        return new self(
            type: 'custom',
            value: '',
            headerName: '',
            callback: $callback,
        );
    }

    public function process(RequestContext $request, TransportInterface $next): HttpResponse
    {
        $request = match ($this->type) {
            'bearer'  => $request->withHeaders(['Authorization' => "Bearer {$this->value}"]),
            'basic'   => $request->withHeaders(['Authorization' => "Basic {$this->value}"]),
            'api_key' => $request->withHeaders([$this->headerName => $this->value]),
            'custom'  => $this->callback !== null ? ($this->callback)($request) : $request,
            default   => $request,
        };

        return $next->send($request);
    }
}
