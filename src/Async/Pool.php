<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Async;

use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Transport\CurlTransport;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Concurrent request pool using curl_multi_*. Executes multiple
 * requests in parallel with configurable concurrency.
 *
 * Usage:
 *   $responses = Pool::send($transport, $requests, concurrency: 5);
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class Pool
{
    /**
     * Send multiple requests concurrently.
     *
     * @param TransportInterface   $transport   The transport to use.
     * @param list<RequestContext>  $requests    Requests to send.
     * @param int                  $concurrency Max concurrent requests.
     *
     * @return list<HttpResponse>  Responses in the same order as requests.
     */
    public static function send(
        TransportInterface $transport,
        array $requests,
        int $concurrency = 5,
    ): array {
        if ($requests === []) {
            return [];
        }

        // The cURL multi path bypasses send(); only use it for the native transport.
        if ($concurrency <= 1 || !$transport instanceof CurlTransport) {
            return self::sendSequential($transport, $requests);
        }

        return self::sendConcurrent($requests, $concurrency);
    }

    /**
     * @param list<RequestContext> $requests
     *
     * @return list<HttpResponse>
     */
    private static function sendSequential(TransportInterface $transport, array $requests): array
    {
        $responses = [];
        foreach ($requests as $request) {
            $responses[] = $transport->send($request);
        }
        return $responses;
    }

    /**
     * @param list<RequestContext> $requests
     *
     * @return list<HttpResponse>
     */
    private static function sendConcurrent(array $requests, int $concurrency): array
    {
        $mh = curl_multi_init();
        /** @var array<int, \CurlHandle> $handles */
        $handles = [];
        /** @var array<int, int> $handleToIndex Index mapping */
        $handleToIndex = [];
        /** @var array<int, array<string, string>> $responseHeaders */
        $responseHeaders = [];
        /** @var list<HttpResponse|null> $responses */
        $responses = array_fill(0, count($requests), null);

        $pending = $requests;
        $pendingKeys = array_keys($pending);
        $active = 0;
        $offset = 0;

        while ($offset < count($pendingKeys) || $active > 0) {
            // Fill up to concurrency
            while ($active < $concurrency && $offset < count($pendingKeys)) {
                $idx = $pendingKeys[$offset];
                $request = $pending[$idx];
                $ch = curl_init();

                if ($ch === false) {
                    $responses[$idx] = new HttpResponse(statusCode: 0, body: 'Failed to create cURL handle');
                    $offset++;
                    continue;
                }

                $responseHeaders[$idx] = [];

                $headerList = [];
                foreach ($request->headers as $name => $value) {
                    $headerList[] = "{$name}: {$value}";
                }

                curl_setopt_array($ch, [
                    CURLOPT_URL            => $request->url,
                    CURLOPT_CUSTOMREQUEST  => $request->method->value,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER     => $headerList,
                    CURLOPT_TIMEOUT        => is_int($request->options['timeout'] ?? null) ? $request->options['timeout'] : 30,
                    CURLOPT_CONNECTTIMEOUT => is_int($request->options['connectTimeout'] ?? null) ? $request->options['connectTimeout'] : 5,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 5,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_HEADERFUNCTION => function (\CurlHandle $ch, string $line) use (&$responseHeaders, $idx): int {
                        $trimmed = trim($line);
                        if ($trimmed !== '' && str_contains($trimmed, ':')) {
                            $parts = explode(':', $trimmed, 2);
                            $responseHeaders[$idx][trim($parts[0])] = trim($parts[1]);
                        }
                        return strlen($line);
                    },
                ]);

                if ($request->body !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $request->body);
                }

                curl_multi_add_handle($mh, $ch);
                $handleId = (int) spl_object_id($ch);
                $handles[$handleId] = $ch;
                $handleToIndex[$handleId] = $idx;
                $active++;
                $offset++;
            }

            // Execute
            $running = 0;
            curl_multi_exec($mh, $running);
            curl_multi_select($mh, 0.1);

            // Check for completions
            while ($info = curl_multi_info_read($mh)) {
                /** @var \CurlHandle $ch */
                $ch = $info['handle'];
                $handleId = (int) spl_object_id($ch);
                $idx = $handleToIndex[$handleId] ?? 0;

                $body = curl_multi_getcontent($ch);
                $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

                $responses[$idx] = new HttpResponse(
                    statusCode: $statusCode,
                    body: is_string($body) ? $body : '',
                    headers: $responseHeaders[$idx] ?? [],
                );

                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                unset($handles[$handleId], $handleToIndex[$handleId]);
                $active--;
            }
        }

        curl_multi_close($mh);

        // Fill any null responses with error placeholders
        $result = [];
        foreach ($responses as $response) {
            $result[] = $response ?? new HttpResponse(statusCode: 0, body: 'Request was not executed');
        }

        return $result;
    }
}
