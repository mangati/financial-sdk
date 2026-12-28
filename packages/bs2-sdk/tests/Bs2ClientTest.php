<?php

declare(strict_types=1);

namespace Mangati\Bs2\Tests;

use DateTimeImmutable;
use Mangati\Bs2\Bs2Client;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\Juros;
use Mangati\Bs2\Dto\Multa;
use Mangati\Bs2\Dto\NovoBoleto;
use Mangati\Bs2\Dto\Pagador;
use Mangati\Bs2\Types\Ambiente;
use Mangati\Bs2\Types\Situacao;
use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Bs2\Types\TipoJuros;
use Mangati\Bs2\Types\TipoMulta;
use Mangati\Financial\Exception\ApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class Bs2ClientTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const ID = 'db4a72db-785d-426c-b7f4-b02a319bae14';
    private const BOLETOS = 'https://api.bs2.com/pj/apibanking/forintegration/v1/boletos-hibridos';
    private const PDF = "%PDF-1.5\n\xE2\xE3";

    public function testEmitirBoleto(): void
    {
        $id = $this->client([self::token(), self::json(['boletoHibridoId' => self::ID])])->emitirBoleto(self::boleto());

        $this->assertSame(self::ID, $id);
        [$token, $emit] = $this->requests;
        $this->assertSame('https://api.bs2.com/auth/oauth/v2/token', $token['url']);
        $this->assertContains('Authorization: Basic ' . base64_encode('id:segredo'), $token['options']['headers']);
        $this->assertSame('grant_type=client_credentials&scope=boleto.hibrido', $token['options']['body']);
        $this->assertSame(['POST', self::BOLETOS], [$emit['method'], $emit['url']]);
        $this->assertContains('Authorization: Bearer token-1', $emit['options']['headers']);
        foreach ($this->requests as $request) {
            $this->assertContains('User-Agent: codigo-1', $request['options']['headers']);
        }
        $this->assertEquals([
            'dadosCobranca' => [
                'seuNumero' => '100-A1',
                'dataVencimento' => '2026-12-08',
                'dataLimitePosVencimento' => '2027-01-07',
                'valor' => 10.55,
                'multa' => ['tipo' => 'ValorPercentual', 'valor' => 2],
                'juros' => ['tipo' => 'PercentualAoMesCorrido', 'valor' => 1],
            ],
            'dadosPagador' => [
                'documento' => '12345678909',
                'tipoDocumento' => 'Cpf',
                'nome' => 'Ana',
                'estado' => 'SP',
            ],
        ], $this->sent(1));
    }

    #[DataProvider('unanswered')]
    public function testAnEmissionWithoutConfirmationIsUncertain(MockResponse $response): void
    {
        try {
            $this->client([self::token(), $response])->emitirBoleto(self::boleto());
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertTrue($e->isUncertain);
        }
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function unanswered(): iterable
    {
        yield 'timeout' => [new MockResponse('', ['error' => 'timeout'])];
        yield 'server error' => [new MockResponse('', ['http_code' => 502])];
        yield 'invalid answer' => [new MockResponse('<html>')];
        yield 'without id' => [self::json([])];
    }

    public function testARefusalIsExplained(): void
    {
        $errors = [['descricao' => 'CEP inválido', 'tag' => 'cep'], ['descricao' => 'Valor inválido']];
        $refusal = self::json($errors, 400);

        $this->expectExceptionMessage('BS2: CEP inválido; Valor inválido');
        $this->client([self::token(), $refusal])->emitirBoleto(self::boleto());
    }

    public function testConsultarBoleto(): void
    {
        $boleto = $this->client([self::token(), self::json([
            'situacao' => 'Liquidado',
            'dadosCobranca' => ['valor' => 10.5, 'dataPagamento' => '2026-12-03T10:17:23.6320905'],
        ])])->consultarBoleto(self::ID);

        $this->assertSame(self::BOLETOS . '/' . self::ID, $this->requests[1]['url']);
        $this->assertSame(Situacao::LIQUIDADO, $boleto->situacao);
        $this->assertSame('10.50', $boleto->valor);
        $this->assertSame('2026-12-03T10:17:23-03:00', $boleto->dataPagamento?->format(DATE_ATOM));
    }

    public function testAnUnknownSituationIsKeptInTheData(): void
    {
        $boleto = $this->client([self::token(), self::json(['situacao' => 'Outra'])])->consultarBoleto(self::ID);

        $this->assertNull($boleto->situacao);
        $this->assertSame('Outra', $boleto->dados['situacao']);
    }

    public function testEncontrarBoleto(): void
    {
        $day = new DateTimeImmutable('2026-12-01');
        $list = self::json([['id' => 'x', 'seuNumero' => '100-A10'], ['id' => self::ID, 'seuNumero' => '100-A1']]);
        $client = $this->client([self::token(), $list, self::json([])]);

        $this->assertSame(self::ID, $client->encontrarBoleto('100-A1', $day, $day));
        $this->assertStringEndsWith(
            '?SeuNumero=100-A1&DataInicio=2026-12-01&DataFim=2026-12-01',
            $this->requests[1]['url'],
        );
        $this->assertNull($client->encontrarBoleto('100-A1', $day, $day));
    }

    #[DataProvider('pdfs')]
    public function testThePdfInAnyOfItsForms(string $content): void
    {
        $this->assertSame(self::PDF, $this->client([self::token(), new MockResponse($content)])->baixarPdf(self::ID));
        $this->assertSame(self::BOLETOS . '/' . self::ID . '/pdf', $this->requests[1]['url']);
    }

    /** @return iterable<string, array{string}> */
    public static function pdfs(): iterable
    {
        yield 'binary' => [self::PDF];
        yield 'base64' => [base64_encode(self::PDF)];
        yield 'json' => [(string) json_encode(base64_encode(self::PDF))];
    }

    public function testSomethingElseIsNotAPdf(): void
    {
        $this->expectExceptionMessage('BS2: a resposta não é um PDF');
        $this->client([self::token(), new MockResponse('processando')])->baixarPdf(self::ID);
    }

    public function testCancelarBoleto(): void
    {
        $this->client([self::token(), new MockResponse('', ['http_code' => 202])])->cancelarBoleto(self::ID);

        $this->assertSame('POST', $this->requests[1]['method']);
        $this->assertSame(self::BOLETOS . '/' . self::ID, $this->requests[1]['url']);
    }

    public function testARefusedTokenIsReplacedOnce(): void
    {
        $denied = static fn (): MockResponse => new MockResponse('', ['http_code' => 401]);
        $registered = self::json(['situacao' => 'Registrado']);
        $client = $this->client([self::token(), $denied(), self::token('token-2'), $registered]);

        $this->assertSame(Situacao::REGISTRADO, $client->consultarBoleto(self::ID)->situacao);
        $this->assertContains('Authorization: Bearer token-2', $this->requests[3]['options']['headers']);

        $this->expectExceptionMessage('BS2: HTTP 401');
        $this->client([self::token(), $denied(), self::token('token-2'), $denied()])->consultarBoleto(self::ID);
    }

    public function testWithoutATokenNothingWasAsked(): void
    {
        try {
            $this->client([new MockResponse('', ['http_code' => 503])])->emitirBoleto(self::boleto());
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertFalse($e->isUncertain);
        }
    }

    /** @param list<MockResponse> $responses */
    private function client(array $responses): Bs2Client
    {
        $credenciais = new Credenciais('id', 'segredo', 'boleto.hibrido', 'codigo-1');

        return new Bs2Client($this->httpClient($responses), $credenciais, Ambiente::PRODUCAO);
    }

    private static function token(string $token = 'token-1'): MockResponse
    {
        return self::json(['access_token' => $token, 'expires_in' => 300]);
    }

    private static function boleto(): NovoBoleto
    {
        return new NovoBoleto(
            seuNumero: '100-A1',
            valor: '10.55',
            dataVencimento: new DateTimeImmutable('2026-12-08'),
            dataLimitePosVencimento: new DateTimeImmutable('2027-01-07'),
            pagador: new Pagador('12345678909', TipoDocumento::CPF, 'Ana', estado: 'SP'),
            multa: new Multa(TipoMulta::VALOR_PERCENTUAL, '2.00'),
            juros: new Juros(TipoJuros::PERCENTUAL_AO_MES_CORRIDO, '1.00'),
        );
    }
}
