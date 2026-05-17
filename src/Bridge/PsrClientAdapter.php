<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Bridge;

use MonkeysLegion\HttpClient\HttpClient;
use MonkeysLegion\HttpClient\Enum\HttpMethod;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

use RuntimeException;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * PSR-18 ClientInterface adapter wrapping the MonkeysLegion HttpClient.
 * Drop-in replacement for Guzzle or any PSR-18 consumer.
 *
 * Usage:
 *   $psrClient = new PsrClientAdapter($httpClient, $responseFactory, $streamFactory);
 *   $response = $psrClient->sendRequest($psrRequest);
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class PsrClientAdapter implements ClientInterface
{
    /** @var (\Closure(int, array<string, string>, string): ResponseInterface)|null */
    private ?\Closure $responseBuilder;

    /**
     * @param HttpClient $client The MonkeysLegion HTTP client.
     * @param (\Closure(int, array<string, string>, string): ResponseInterface)|null $responseBuilder
     *        Optional factory closure to build PSR-7 responses. If null, requires guzzlehttp/psr7.
     */
    public function __construct(
        private readonly HttpClient $client,
        ?\Closure $responseBuilder = null,
    ) {
        $this->responseBuilder = $responseBuilder;
    }

    /**
     * @throws ClientExceptionInterface
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $method = HttpMethod::tryFrom(strtoupper($request->getMethod()));
        if ($method === null) {
            throw new class ("Unsupported HTTP method: {$request->getMethod()}") extends RuntimeException implements ClientExceptionInterface {};
        }

        // Extract headers as string map
        /** @var array<string, string> $headers */
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[$name] = implode(', ', $values);
        }

        $body = $request->getBody()->getContents();

        try {
            $response = $this->client
                ->newRequest()
                ->withHeaders($headers)
                ->withBody($body !== '' ? $body : '', $headers['Content-Type'] ?? 'application/octet-stream')
                ->send($method, (string) $request->getUri());

            return $this->buildPsrResponse($response->statusCode, $response->headers, $response->body);
        } catch (\Throwable $e) {
            throw new class ($e->getMessage(), (int) $e->getCode(), $e) extends RuntimeException implements ClientExceptionInterface {};
        }
    }

    /**
     * @param array<string, string> $headers
     */
    private function buildPsrResponse(int $status, array $headers, string $body): ResponseInterface
    {
        if ($this->responseBuilder !== null) {
            return ($this->responseBuilder)($status, $headers, $body);
        }

        // Auto-detect Guzzle PSR-7
        if (class_exists(\GuzzleHttp\Psr7\Response::class)) {
            /** @var array<string, list<string>> $psrHeaders */
            $psrHeaders = [];
            foreach ($headers as $name => $value) {
                $psrHeaders[$name] = [$value];
            }
            return new \GuzzleHttp\Psr7\Response($status, $psrHeaders, $body);
        }

        throw new RuntimeException(
            'No PSR-7 response factory available. Install guzzlehttp/psr7 or provide a responseBuilder closure.',
        );
    }
}
