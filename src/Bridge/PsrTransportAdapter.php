<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Bridge;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Exception\ConnectionException;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Wraps any PSR-18 ClientInterface as a MonkeysLegion TransportInterface.
 * Allows using Guzzle or Symfony HttpClient as the underlying transport.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class PsrTransportAdapter implements TransportInterface
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {}

    public function send(RequestContext $request): HttpResponse
    {
        $psrRequest = $this->requestFactory->createRequest(
            $request->method->value,
            $request->url,
        );

        foreach ($request->headers as $name => $value) {
            $psrRequest = $psrRequest->withHeader($name, $value);
        }

        if ($request->body !== null) {
            $psrRequest = $psrRequest->withBody(
                $this->streamFactory->createStream($request->body),
            );
        }

        $startTime = microtime(true);

        try {
            $psrResponse = $this->client->sendRequest($psrRequest);
        } catch (\Throwable $e) {
            throw new ConnectionException(
                message: "PSR-18 transport error: {$e->getMessage()}",
                url: $request->url,
                code: (int) $e->getCode(),
                previous: $e,
            );
        }

        $duration = microtime(true) - $startTime;

        // Extract headers
        /** @var array<string, string> $headers */
        $headers = [];
        foreach ($psrResponse->getHeaders() as $name => $values) {
            $headers[$name] = implode(', ', $values);
        }

        return new HttpResponse(
            statusCode: $psrResponse->getStatusCode(),
            body: (string) $psrResponse->getBody(),
            headers: $headers,
            duration: $duration,
        );
    }
}
