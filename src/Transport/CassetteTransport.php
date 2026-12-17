<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Transport;

use Closure;
use JsonException;
use LogicException;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Exception\CassetteException;
use SensitiveParameter;
use SplQueue;
use stdClass;

/** Explicit record/replay modes for deterministic, local test fixtures. */
final class CassetteTransport implements TransportInterface
{
    private const int VERSION = 1;

    /** @var list<array{key: string, status: int, bodyBase64: ?string}> */
    private array $entries = [];

    /** @var array<string, SplQueue<HttpResponse>> */
    private array $pending = [];

    /** @param (Closure(HttpResponse): string)|null $captureBody */
    private function __construct(
        private readonly ?TransportInterface $source,
        private readonly ?Closure $captureBody = null,
    ) {}

    /**
     * Explicitly dispatch to $source and record its returned responses.
     * The optional callback must return only response bytes safe to store.
     *
     * @param (Closure(HttpResponse): string)|null $captureBody
     */
    public static function record(TransportInterface $source, ?Closure $captureBody = null): self
    {
        return new self($source, $captureBody);
    }

    /** Load serialized fixture contents, not a path or URL. Replay has no source transport. */
    public static function replay(#[SensitiveParameter] string $json): self
    {
        try {
            $data = json_decode($json, depth: 8, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new CassetteException('Cassette is not valid JSON.');
        }

        if (!$data instanceof stdClass || count(get_object_vars($data)) !== 2
            || ($data->version ?? null) !== self::VERSION || !is_array($data->entries ?? null)) {
            throw new CassetteException('Invalid or unsupported cassette format.');
        }

        $transport = new self(null);
        foreach ($data->entries as $entry) {
            if (!$entry instanceof stdClass || count(get_object_vars($entry)) !== 3
                || !is_string($entry->key ?? null) || preg_match('/\A[a-f0-9]{64}\z/', $entry->key) !== 1
                || !is_int($entry->status ?? null) || $entry->status < 100 || $entry->status > 599
                || !property_exists($entry, 'bodyBase64')) {
                throw new CassetteException('Invalid cassette entry.');
            }

            $body = '';
            if ($entry->bodyBase64 !== null) {
                if (!is_string($entry->bodyBase64) || ($decoded = base64_decode($entry->bodyBase64, true)) === false
                    || base64_encode($decoded) !== $entry->bodyBase64) {
                    throw new CassetteException('Invalid cassette response body.');
                }
                $body = $decoded;
            }

            /** @var SplQueue<HttpResponse> $queue */
            $queue = $transport->pending[$entry->key] ?? new SplQueue();
            $queue->enqueue(new HttpResponse($entry->status, $body));
            $transport->pending[$entry->key] = $queue;
        }

        return $transport;
    }

    /** Export the recorded entries as versioned JSON. The caller owns fixture file I/O. */
    public function toJson(): string
    {
        if ($this->source === null) {
            throw new LogicException('Only a recording cassette can be exported.');
        }

        return json_encode(
            ['version' => self::VERSION, 'entries' => $this->entries],
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        ) . "\n";
    }

    public function send(#[SensitiveParameter] RequestContext $request): HttpResponse
    {
        $key = self::requestKey($request);
        if ($this->source === null) {
            $queue = $this->pending[$key] ?? null;
            if ($queue === null || $queue->isEmpty()) {
                throw new CassetteException('No unused cassette response matches this request.');
            }

            return $queue->dequeue();
        }

        $response = $this->source->send($request);
        if ($response->statusCode < 100 || $response->statusCode > 599) {
            throw new CassetteException('Cannot record an invalid HTTP status code.');
        }

        $this->entries[] = [
            'key' => $key,
            'status' => $response->statusCode,
            'bodyBase64' => $this->captureBody === null ? null : base64_encode(($this->captureBody)($response)),
        ];

        return $response;
    }

    private static function requestKey(#[SensitiveParameter] RequestContext $request): string
    {
        // Strip the entire query and fragment, including any unknown secret parameter names.
        $target = substr($request->url, 0, strcspn($request->url, '?#'));
        $url = parse_url($target);
        if ($target === '' || $url === false || preg_match('/[\x00-\x20\x7f]/', $target) === 1) {
            throw new CassetteException('Cassette matching requires an HTTP(S) URL or relative path.');
        }

        $scheme = strtolower($url['scheme'] ?? '');
        $host = strtolower($url['host'] ?? '');
        if ($scheme === '' ? $host !== '' : ($host === '' || !in_array($scheme, ['http', 'https'], true))) {
            throw new CassetteException('Cassette matching requires an HTTP(S) URL or relative path.');
        }

        $port = $url['port'] ?? ($scheme === 'https' ? 443 : ($scheme === 'http' ? 80 : 0));
        $path = $url['path'] ?? '/';

        // Userinfo never participates. No raw host or path is written to the fixture.
        return hash('sha256', implode("\n", [$request->method->value, $scheme, $host, (string) $port, $path]));
    }
}
