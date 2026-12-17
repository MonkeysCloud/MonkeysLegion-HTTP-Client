# MonkeysLegion HTTP Client v1

Enterprise outbound HTTP client for MonkeysLegion: fluent API, cURL transport with connection pooling, middleware pipeline, retry/backoff, PSR-18 bridge, async pools. Zero external runtime dependencies — just `ext-curl` and PSR interfaces.

## Features

| Feature | Description |
|---|---|
| **Fluent API** | `$client->withToken($t)->post('/api', $data)` |
| **cURL Transport** | Connection pooling, keep-alive, TLS session reuse, LRU eviction |
| **Middleware Pipeline** | Retry, Auth, Logging, RateLimit, Timeout — composable chain |
| **Retry with Backoff** | Constant, linear, exponential, exponential+jitter strategies |
| **PSR-18 Bridge** | Bidirectional: use as PSR-18 client or wrap any PSR-18 as transport |
| **Async Pool** | Concurrent `curl_multi_*` requests with configurable concurrency |
| **Mock Transport** | Queued responses + request history for testing |
| **HTTP Cassettes** | Explicit recording and deterministic offline replay |
| **Event System** | RequestSending, ResponseReceived, RequestFailed, RetryAttempted |
| **PHPStan Level 9** | Full static analysis compliance, 0 errors |

## Requirements

- **PHP 8.4+**
- **ext-curl**
- `psr/http-client` ^1.0
- `psr/http-message` ^2.0
- `psr/http-factory` ^1.1

## Installation

```bash
composer require monkeyscloud/monkeyslegion-http-client
```

## Quick Start

```php
use MonkeysLegion\HttpClient\HttpClient;
use MonkeysLegion\HttpClient\DTO\ClientConfig;

$client = new HttpClient(new ClientConfig(
    baseUrl: 'https://api.example.com',
    timeout: 15,
));

// GET with query params
$response = $client->get('/users', query: ['page' => '1', 'limit' => '25']);
$users = $response->json();

// POST with JSON body
$response = $client->post('/users', json: [
    'name'  => 'Jorge',
    'email' => 'jorge@monkeys.cloud',
]);

// Fluent builder
$response = $client
    ->withToken($apiToken)
    ->withHeader('X-Request-Id', uniqid())
    ->timeout(5)
    ->post('/orders', ['product_id' => 42, 'qty' => 1]);

// Response helpers
$response->statusCode;    // 201
$response->isOk;          // true
$response->json();        // ['id' => 1, 'name' => 'Jorge']
$response->get('id');     // 1
$response->header('X-RateLimit-Remaining'); // "42"
$response->duration;      // 0.234 (seconds)
```

## Architecture

```
┌──────────────────────────────────────────────────────┐
│                   HttpClient (fluent)                 │
└──────────────────────┬───────────────────────────────┘
                       ▼
┌──────────────────────────────────────────────────────┐
│              Middleware Pipeline                      │
│  Retry → RateLimit → Auth → Logging → Timeout → …  │
└──────────────────────┬───────────────────────────────┘
                       ▼
┌──────────────────────────────────────────────────────┐
│                Transport Layer                       │
│  ┌───────────┐  ┌──────────┐  ┌────────────────┐   │
│  │ CurlTransp│  │MockTransp│  │PsrTranspAdapter│   │
│  │ (pooled)  │  │(testing) │  │(Guzzle bridge) │   │
│  └───────────┘  └──────────┘  └────────────────┘   │
└──────────────────────────────────────────────────────┘
```

## Middleware

### Retry

```php
use MonkeysLegion\HttpClient\Middleware\RetryMiddleware;
use MonkeysLegion\HttpClient\Retry\RetryPolicy;
use MonkeysLegion\HttpClient\Enum\BackoffStrategy;
use MonkeysLegion\HttpClient\Pipeline\MiddlewarePipeline;
use MonkeysLegion\HttpClient\Transport\CurlTransport;

$transport = new MiddlewarePipeline(new CurlTransport());
$transport->pipe(new RetryMiddleware(new RetryPolicy(
    maxAttempts: 3,
    backoff: BackoffStrategy::ExponentialJitter,
    baseDelayMs: 100,
    maxDelayMs: 5000,
    retryableStatusCodes: [429, 500, 502, 503, 504],
)));

$client = new HttpClient(transport: $transport);
```

### Authentication

```php
use MonkeysLegion\HttpClient\Middleware\AuthMiddleware;

// Bearer token
$transport->pipe(AuthMiddleware::bearer($token));

// Basic auth
$transport->pipe(AuthMiddleware::basic('user', 'pass'));

// API key header
$transport->pipe(AuthMiddleware::apiKey('sk_live_xxx', 'X-API-Key'));

// Custom callback
$transport->pipe(AuthMiddleware::custom(fn($req) =>
    $req->withHeaders(['X-Signature' => hmac($req->body)])
));
```

### Logging (PSR-3)

```php
use MonkeysLegion\HttpClient\Middleware\LoggingMiddleware;

$transport->pipe(new LoggingMiddleware(
    logger: $psrLogger,
    level: 'debug',
    bodyLimit: 1024, // truncate bodies > 1KB
));
// Automatically redacts Authorization, Cookie, X-API-Key headers
```

### Rate Limiting

```php
use MonkeysLegion\HttpClient\Middleware\RateLimitMiddleware;

$transport->pipe(new RateLimitMiddleware(maxPerSecond: 10));
// Per-domain token bucket
```

### Timeout

```php
use MonkeysLegion\HttpClient\Middleware\TimeoutMiddleware;

$transport->pipe(new TimeoutMiddleware(timeout: 30, connectTimeout: 5));
```

## PSR-18 Bridge

### Use HttpClient as PSR-18

```php
use MonkeysLegion\HttpClient\Bridge\PsrClientAdapter;

$psrClient = new PsrClientAdapter($httpClient);
$psrResponse = $psrClient->sendRequest($psrRequest);
// Works as drop-in for any PSR-18 consumer (Stripe, AWS SDK, etc.)
```

### Use Guzzle as Transport

```php
use MonkeysLegion\HttpClient\Bridge\PsrTransportAdapter;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;

$guzzle = new GuzzleClient();
$factory = new HttpFactory();
$transport = new PsrTransportAdapter($guzzle, $factory, $factory);

$client = new HttpClient(transport: $transport);
```

## Async / Concurrent Requests

```php
use MonkeysLegion\HttpClient\Async\Pool;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Enum\HttpMethod;

$requests = [
    new RequestContext(HttpMethod::GET, 'https://api.example.com/users/1'),
    new RequestContext(HttpMethod::GET, 'https://api.example.com/users/2'),
    new RequestContext(HttpMethod::GET, 'https://api.example.com/users/3'),
];

$responses = Pool::send($transport, $requests, concurrency: 5);
// Returns list<HttpResponse> in same order as requests
```

Non-cURL transports (including mocks and cassettes) use their own `send()` sequentially, even when a higher concurrency is requested.

## Testing

```php
use MonkeysLegion\HttpClient\Transport\MockTransport;
use MonkeysLegion\HttpClient\HttpClient;

$mock = new MockTransport();
$mock->enqueueJson(['id' => 1, 'name' => 'Test'], statusCode: 201);

$client = new HttpClient(transport: $mock);
$response = $client->post('/users', json: ['name' => 'Test']);

assert($response->statusCode === 201);
assert($response->get('name') === 'Test');
assert($mock->requestCount() === 1);
assert($mock->assertSent('/users'));
```

### Offline HTTP cassettes

```php
use MonkeysLegion\HttpClient\HttpClient;
use MonkeysLegion\HttpClient\Transport\CassetteTransport;
use MonkeysLegion\HttpClient\Transport\MockTransport;

$mock = (new MockTransport())->enqueueJson(['id' => 1], statusCode: 201);
$recording = CassetteTransport::record($mock);
(new HttpClient(transport: $recording))->post('https://example.test/users');
$json = $recording->toJson(); // Save to a trusted local fixture if needed.

$offline = new HttpClient(transport: CassetteTransport::replay($json));
$response = $offline->post('https://example.test/users');
assert($response->statusCode === 201);
assert($response->body === ''); // Bodies are absent by default.
```

- Recording explicitly calls the supplied transport and returns its original response. Use mocks for offline recording; supplying a live transport can perform real requests. Thrown transport failures are not recorded.
- Replay takes JSON **contents**, not a path or URL. It has no delegate, never falls back to the network or follows redirects, and throws `CassetteException` on invalid fixtures, misses or exhaustion. It consumes responses FIFO **per key**; create a fresh replay for another run. This does not suppress side effects in application code or middleware outside the transport.
- Keys are SHA-256 digests of method, normalized scheme/host/port, and exact path. URL user info, query strings and fragments, request headers, bodies, options and metadata do not participate. Requests differing only in those fields share a FIFO; use separate fixtures if they must be distinguished. Relative paths do not match absolute URLs. The digest is not encryption and predictable hosts/paths can be guessed: use synthetic URLs and do not put secrets in hostnames or paths.
- Fixtures omit all headers, request bodies and timing. Replayed responses have empty headers and zero duration. For a test that needs a response body, pass `captureBody: static fn (HttpResponse $response): string => ...` to `record()` (`HttpResponse` is in `MonkeysLegion\HttpClient\DTO`) and return only bytes intended for the fixture. Base64 preserves binary data; it does not redact or encrypt it. Never capture unreviewed bodies or commit secret-bearing fixtures.
- Version 1 fixtures are in memory, intended for small, trusted, single-process tests. File persistence, access control and sharing are the caller's responsibility.

## Configuration

```bash
php ml http-client:install
```

```
http_client {
    timeout         = ${HTTP_CLIENT_TIMEOUT:-30}
    connect_timeout = ${HTTP_CLIENT_CONNECT_TIMEOUT:-5}
    verify_ssl      = ${HTTP_CLIENT_VERIFY_SSL:-true}
    max_redirects   = ${HTTP_CLIENT_MAX_REDIRECTS:-5}
    user_agent      = ${HTTP_CLIENT_USER_AGENT:-MonkeysLegion/2.0}
    pool_size       = ${HTTP_CLIENT_POOL_SIZE:-10}
    throw_on_error  = ${HTTP_CLIENT_THROW_ON_ERROR:-false}

    retry {
        max_attempts = ${HTTP_CLIENT_RETRY_MAX:-3}
        backoff      = ${HTTP_CLIENT_RETRY_BACKOFF:-exponential_jitter}
        base_delay   = ${HTTP_CLIENT_RETRY_DELAY:-100}
        max_delay    = ${HTTP_CLIENT_RETRY_MAX_DELAY:-5000}
    }
}
```

## Events

| Event | When |
|---|---|
| `RequestSending` | Before request is sent |
| `ResponseReceived` | After response received |
| `RequestFailed` | On connection/timeout failure |
| `RetryAttempted` | When retry is triggered |

## Response API

```php
$response->statusCode;     // int
$response->body;           // string (raw)
$response->headers;        // array<string, string>
$response->duration;       // float (seconds)
$response->isOk;           // 2xx
$response->isRedirect;     // 3xx
$response->isClientError;  // 4xx
$response->isServerError;  // 5xx
$response->isFailed;       // 4xx or 5xx
$response->json();         // array<string, mixed>
$response->get('key');     // dot-notation access
$response->header('name'); // case-insensitive header lookup
$response->toArray();      // full response as array
```

## License

MIT © [MonkeysCloud](https://monkeys.cloud)
