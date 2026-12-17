<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Tests;

use MonkeysLegion\HttpClient\Async\Pool;
use MonkeysLegion\HttpClient\Contracts\TransportInterface;
use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;
use MonkeysLegion\HttpClient\Enum\HttpMethod;
use MonkeysLegion\HttpClient\Exception\CassetteException;
use MonkeysLegion\HttpClient\HttpClient;
use MonkeysLegion\HttpClient\Transport\CassetteTransport;
use MonkeysLegion\HttpClient\Transport\MockTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CassetteTransportTest extends TestCase
{
    public function testDefaultFixtureContainsOnlyMatchingKeysAndStatuses(): void
    {
        $request = new RequestContext(
            HttpMethod::POST,
            'HTTPS://user:password@EXAMPLE.TEST:443/widgets?unknown=private-query#private-fragment',
            headers: ['aUtHoRiZaTiOn' => 'private-auth', 'X-Custom' => 'private-header'],
            body: 'private-request-body',
            options: ['proxy' => 'private-proxy'],
            metadata: ['test' => 'private-metadata'],
        );
        $response = new HttpResponse(
            201,
            'private-response-body',
            ['Set-Cookie' => 'private-cookie', 'Location' => '/private-redirect'],
            7.5,
        );
        $mock = (new MockTransport())->enqueue($response);
        $recording = CassetteTransport::record($mock);
        self::assertSame($response, $recording->send($request));
        self::assertSame($request, $mock->lastRequest());

        $json = $recording->toJson();
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            'version' => 1,
            'entries' => [[
                'key' => hash('sha256', "POST\nhttps\nexample.test\n443\n/widgets"),
                'status' => 201,
                'bodyBase64' => null,
            ]],
        ], $data);

        $client = new HttpClient(transport: CassetteTransport::replay($json));
        $replayed = $client->post('https://example.test/widgets?other=value', json: ['other' => 'body']);
        self::assertSame(201, $replayed->statusCode);
        self::assertSame('', $replayed->body);
        self::assertSame([], $replayed->headers);
        self::assertSame(0.0, $replayed->duration);
        self::assertSame(1, $mock->requestCount());
    }

    public function testStableSerializationAndFifoPerKeyWithNoPoolBypass(): void
    {
        $a = new RequestContext(HttpMethod::GET, '/a?first=1');
        $b = new RequestContext(HttpMethod::GET, '/b');
        $sameAsA = new RequestContext(HttpMethod::GET, '/a?second=2');
        $requests = [$a, $b, $sameAsA];
        $record = static function (float $duration) use ($requests): string {
            $mock = (new MockTransport())->enqueueMany([
                new HttpResponse(200, 'one', duration: $duration),
                new HttpResponse(202, 'two', duration: $duration),
                new HttpResponse(302, 'three', ['Location' => '/not-followed'], duration: $duration),
            ]);
            $recording = CassetteTransport::record($mock);
            self::assertCount(3, Pool::send($recording, $requests));
            self::assertSame($requests, $mock->history());
            return $recording->toJson();
        };

        $fixture = $record(1.0);
        self::assertSame($fixture, $record(60.0));
        $replay = CassetteTransport::replay($fixture);
        $responses = Pool::send($replay, [$b, $sameAsA, $a]);
        self::assertSame([202, 200, 302], array_map(static fn (HttpResponse $r): int => $r->statusCode, $responses));
        $this->expectException(CassetteException::class);
        $this->expectExceptionMessage('No unused cassette response matches this request.');
        Pool::send($replay, [$a]);
    }

    public function testMissingMethodOrPathNeverConsumesAnEntry(): void
    {
        $mock = (new MockTransport())->enqueue(new HttpResponse(204, ''));
        $recording = CassetteTransport::record($mock);
        (new HttpClient(transport: $recording))->get('/present');
        $client = new HttpClient(transport: CassetteTransport::replay($recording->toJson()));

        foreach ([new RequestContext(HttpMethod::POST, 'present'), new RequestContext(HttpMethod::GET, 'missing')] as $request) {
            try {
                $client->transport()->send($request);
                self::fail('Expected a cassette miss.');
            } catch (CassetteException $e) {
                self::assertSame('No unused cassette response matches this request.', $e->getMessage());
            }
        }

        self::assertSame(204, $client->get('/present')->statusCode);
    }

    public function testExplicitCaptureCanSanitizeAndRetainBinaryResponseBytes(): void
    {
        $safe = "\xff\x00fixture";
        $mock = (new MockTransport())->enqueue(new HttpResponse(200, 'private-prefix:' . $safe));
        $recording = CassetteTransport::record(
            $mock,
            captureBody: static fn (HttpResponse $response): string => substr($response->body, strlen('private-prefix:')),
        );
        $request = new RequestContext(HttpMethod::GET, '/binary');
        self::assertSame('private-prefix:' . $safe, $recording->send($request)->body);
        self::assertStringNotContainsString(base64_encode('private-prefix:' . $safe), $recording->toJson());
        self::assertSame($safe, CassetteTransport::replay($recording->toJson())->send($request)->body);
    }

    public function testTransportExceptionsAreNotRecorded(): void
    {
        $source = $this->createMock(TransportInterface::class);
        $source->expects(self::once())->method('send')->willThrowException(new RuntimeException('mock failure'));
        $recording = CassetteTransport::record($source);
        try {
            $recording->send(new RequestContext(HttpMethod::GET, '/failure'));
            self::fail('Expected the original exception.');
        } catch (RuntimeException $e) {
            self::assertSame('mock failure', $e->getMessage());
        }
        self::assertSame(['version' => 1, 'entries' => []], json_decode($recording->toJson(), true));
    }

    public function testInvalidTargetIsRejectedBeforeDispatch(): void
    {
        $mock = new MockTransport();
        $recording = CassetteTransport::record($mock);
        try {
            $recording->send(new RequestContext(HttpMethod::GET, 'not a valid path?private=secret'));
            self::fail('Expected the invalid target to be rejected.');
        } catch (CassetteException $e) {
            self::assertSame('Cassette matching requires an HTTP(S) URL or relative path.', $e->getMessage());
        }
        self::assertSame(0, $mock->requestCount());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidFixtures(): iterable
    {
        $key = str_repeat('0', 64);
        yield 'not valid JSON' => ['not JSON'];
        yield 'unsupported version' => ['{"version":2,"entries":[]}'];
        yield 'entries not a list' => ['{"version":1,"entries":{}}'];
        yield 'invalid key' => ['{"version":1,"entries":[{"key":"url","status":200,"bodyBase64":null}]}'];
        yield 'invalid status' => ["{\"version\":1,\"entries\":[{\"key\":\"$key\",\"status\":0,\"bodyBase64\":null}]}"];
        yield 'invalid body' => ["{\"version\":1,\"entries\":[{\"key\":\"$key\",\"status\":200,\"bodyBase64\":\"!\"}]}"];
        yield 'missing body' => ["{\"version\":1,\"entries\":[{\"key\":\"$key\",\"status\":200}]}"];
    }

    #[DataProvider('invalidFixtures')]
    public function testInvalidFixtureIsRejectedAtLoad(string $fixture): void
    {
        $this->expectException(CassetteException::class);
        CassetteTransport::replay($fixture);
    }
}
