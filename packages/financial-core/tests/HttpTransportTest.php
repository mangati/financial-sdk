<?php

declare(strict_types=1);

namespace Mangati\Financial\Tests;

use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Util\Data;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpTransportTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const URL = 'https://api.test/x';

    public function testTheJsonOfASuccessIsReturned(): void
    {
        $this->assertSame(['a' => 1], $this->transport(self::json(['a' => 1]))->json('GET', self::URL));
        $empty = new MockResponse('', ['http_code' => 204]);
        $this->assertSame([], $this->transport($empty)->json('PUT', self::URL));
    }

    #[DataProvider('failures')]
    public function testAFailureTellsWhetherTheRequestMayHaveBeenDone(
        MockResponse $response,
        string $message,
        ?int $status,
        bool $isUncertain,
    ): void {
        try {
            $this->transport($response)->json('POST', self::URL);
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertStringStartsWith($message, $e->getMessage());
            $this->assertSame($status, $e->statusCode);
            $this->assertSame($isUncertain, $e->isUncertain);
            $this->assertFalse($e->asCertain()->isUncertain);
            $this->assertSame($e->getMessage(), $e->asCertain()->getMessage());
        }
    }

    /** @return iterable<string, array{MockResponse, string, ?int, bool}> */
    public static function failures(): iterable
    {
        yield 'refused' => [self::json(['error' => 'CPF inválido'], 400), 'Banco: CPF inválido', 400, false];
        yield 'refused, not json' => [new MockResponse('<html>', ['http_code' => 403]), 'Banco: HTTP 403', 403, false];
        yield 'server error' => [new MockResponse('', ['http_code' => 502]), 'Banco: HTTP 502', 502, true];
        yield 'timeout' => [new MockResponse('', ['error' => 'timeout']), 'Banco: sem resposta', null, true];
        yield 'invalid answer' => [new MockResponse('<html>'), 'Banco: a resposta não é um JSON válido', null, true];
    }

    public function testTheBodyIsKeptOutOfTheMessage(): void
    {
        try {
            $this->transport(self::json(['cpf' => '12345678909'], 422))->json('POST', self::URL);
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertStringNotContainsString('12345678909', $e->getMessage());
            $this->assertStringContainsString('12345678909', (string) $e->body);
        }
    }

    public function testAnErrorInASuccessOnlyCountsWhenTheProviderDoesThat(): void
    {
        $answer = ['error' => 'Chave inválida'];
        $this->assertSame($answer, $this->transport(self::json($answer))->json('GET', self::URL));

        $this->expectExceptionMessage('Banco: Chave inválida');
        $this->transport(self::json($answer), errorsInSuccess: true)->json('GET', self::URL);
    }

    private function transport(MockResponse $response, bool $errorsInSuccess = false): HttpTransport
    {
        return new HttpTransport(
            $this->httpClient([$response]),
            'Banco',
            static fn (array $body): ?string => Data::string($body, 'error'),
            $errorsInSuccess,
        );
    }
}
