<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CalcVzrTest extends WebTestCase
{
    private const URL = '/api/client/vzr/calc';
    private const INPUT = [
        'sum' => 30000,
        'startDate' => '2025-10-01',
        'endDate' => '2025-10-03',
        'code' => 'EUR',
    ];
    private const RATES = <<<'XML'
        <ValCurs>
            <Valute><CharCode>USD</CharCode><Nominal>10</Nominal><Value>901,2346</Value></Valute>
            <Valute><CharCode>EUR</CharCode><Nominal>1</Nominal><Value>80,0000</Value></Valute>
        </ValCurs>
        XML;

    private KernelBrowser $client;
    private MockHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = self::createClient();
        $this->http = new MockHttpClient();
        self::getContainer()->set('http_client', $this->http);
        // Moscow has already crossed midnight on September 30.
        self::getContainer()->set('clock', new MockClock('2025-09-29 21:30:00 UTC'));
    }

    public function testThreeDayExampleUsesTodaysMoscowRate(): void
    {
        $response = new MockResponse(self::RATES);
        $this->http->setResponseFactory($response);
        $this->client->jsonRequest('POST', self::URL, self::INPUT);

        $data = $this->jsonResponse(200);
        self::assertCount(6, $data);
        self::assertSame(1.8, $data['costInCurrency']);
        self::assertSame(144, $data['costInRubles']);
        self::assertSame(3, $data['days']);
        self::assertSame(0.6, $data['dailyCoefficient']);
        self::assertSame(80, $data['currencyRate']);
        self::assertSame(30000, $data['insuranceSum']);
        self::assertSame('GET', $response->getRequestMethod());
        parse_str(parse_url($response->getRequestUrl(), PHP_URL_QUERY), $query);
        self::assertSame('30/09/2025', $query['date_req']);
    }

    public function testOneDayTripUsesDollarNominalAndRoundsAmounts(): void
    {
        $this->http->setResponseFactory(new MockResponse(self::RATES));
        $this->client->jsonRequest('POST', self::URL, [
            'sum' => 50000,
            'code' => 'USD',
            'endDate' => self::INPUT['startDate'],
        ] + self::INPUT);

        $data = $this->jsonResponse(200);
        self::assertSame(1, $data['days']);
        self::assertSame(50000, $data['insuranceSum']);
        self::assertSame(0.8, $data['dailyCoefficient']);
        self::assertSame(0.8, $data['costInCurrency']);
        self::assertSame(90.1235, $data['currencyRate']);
        self::assertSame(72.1, $data['costInRubles']);
    }

    #[DataProvider('invalidRequests')]
    public function testInvalidRequestSkipsRateLookup(string $body, int $status): void
    {
        $this->client->request('POST', self::URL, server: ['CONTENT_TYPE' => 'application/json'], content: $body);

        $this->assertJsonError($status);
        self::assertSame(0, $this->http->getRequestsCount());
    }

    public static function invalidRequests(): iterable
    {
        foreach (['empty body' => '', 'malformed JSON' => '{', 'scalar JSON' => 'null'] as $name => $body) {
            yield $name => [$body, 400];
        }

        foreach (array_keys(self::INPUT) as $field) {
            $input = self::INPUT;
            unset($input[$field]);
            yield "missing $field" => [json_encode($input, JSON_THROW_ON_ERROR), 422];
        }

        foreach ([
            'string sum' => ['sum' => '30000'],
            'fractional sum' => ['sum' => 30000.5],
            'unsupported sum' => ['sum' => 40000],
            'negative sum' => ['sum' => -30000],
            'unsupported currency' => ['code' => 'GBP'],
            'short currency' => ['code' => 'EU'],
            'lowercase currency' => ['code' => 'usd'],
            'null currency' => ['code' => null],
            'array start' => ['startDate' => []],
            'numeric end' => ['endDate' => 20251003],
            'nonexistent day' => ['startDate' => '2025-09-31'],
            'non-leap year' => ['endDate' => '2026-02-29'],
            'unpadded day' => ['endDate' => '2025-10-3'],
            'timestamp' => ['startDate' => '2025-10-01T00:00:00Z'],
            'past start' => ['startDate' => '2025-09-29'],
            'today in Moscow' => ['startDate' => '2025-09-30'],
            'today as end' => ['endDate' => '2025-09-30'],
            'reversed future dates' => ['startDate' => '2025-10-04'],
        ] as $name => $changes) {
            yield $name => [json_encode($changes + self::INPUT, JSON_THROW_ON_ERROR), 422];
        }
    }

    #[DataProvider('rateFailures')]
    public function testRateFailureReturnsBadGateway(string $body, array $info = []): void
    {
        $this->http->setResponseFactory(new MockResponse($body, $info));
        $this->client->jsonRequest('POST', self::URL, self::INPUT);

        $this->assertJsonError(502);
        self::assertSame(1, $this->http->getRequestsCount());
    }

    public static function rateFailures(): iterable
    {
        yield 'connection failure' => ['', ['error' => 'Connection failed']];
        yield 'upstream 404' => ['', ['http_code' => 404]];
        yield 'upstream 503' => ['', ['http_code' => 503]];
        yield 'invalid XML' => ['<ValCurs>'];
        yield 'currency absent' => ['<ValCurs/>'];
        foreach (['zero nominal' => ['0', '80'], 'zero rate' => ['1', '0'], 'invalid rate' => ['1', '80x']] as $name => [$nominal, $value]) {
            yield $name => ["<ValCurs><Valute><CharCode>EUR</CharCode><Nominal>$nominal</Nominal><Value>$value</Value></Valute></ValCurs>"];
        }
    }

    private function jsonResponse(int $status): array
    {
        self::assertResponseStatusCodeSame($status);
        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));

        return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function assertJsonError(int $status): void
    {
        $data = $this->jsonResponse($status);
        self::assertIsString($data['error']);
        self::assertNotSame('', trim($data['error']));
    }
}
