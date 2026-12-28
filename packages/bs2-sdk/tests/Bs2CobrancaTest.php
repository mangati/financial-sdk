<?php

declare(strict_types=1);

namespace Mangati\Bs2\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Mangati\Bs2\Bs2Client;
use Mangati\Bs2\Bs2Cobranca;
use Mangati\Bs2\Dto\Cobranca\Multa;
use Mangati\Bs2\Dto\Cobranca\NovoBoleto;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\Pagador;
use Mangati\Bs2\Dto\Usuario;
use Mangati\Bs2\Types\Cobranca\Especie;
use Mangati\Bs2\Types\Cobranca\StatusBoleto;
use Mangati\Bs2\Types\Cobranca\StatusSolicitacao;
use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Financial\Exception\ApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class Bs2CobrancaTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const ID = 'db4a72db-785d-426c-b7f4-b02a319bae14';
    private const PEDIDO = '1b0a7c1e-0a53-4c39-9d3e-0f7f7c0a5a11';
    private const API = 'https://api.bs2.com/pj/forintegration/cobranca';
    private const BOLETOS = self::API . '/v1/boletos';

    public function testEmitirBoleto(): void
    {
        $boleto = $this->cobranca([self::json([
            'id' => self::ID,
            'nossoNumero' => 10008600128,
            'seuNumero' => '100A1',
            'status' => 1,
            'valor' => 10.55,
            'vencimento' => '2026-12-08T00:00:00',
            'codigoDeBarra' => '2109',
            'linhaDigitavel' => '2109001',
        ], 201)])->emitirBoleto(self::boleto());

        $this->assertSame(self::ID, $boleto->id);
        $this->assertSame(10008600128, $boleto->nossoNumero);
        $this->assertSame(StatusBoleto::ABERTO, $boleto->status);
        $this->assertSame('10.55', $boleto->valor);
        $this->assertSame(['2109', '2109001'], [$boleto->codigoBarras, $boleto->linhaDigitavel]);
        $this->assertSame(
            ['POST', self::API . '/v2/boletos/simplificado'],
            [$this->requests[1]['method'], $this->requests[1]['url']],
        );
        $this->assertEquals([
            'seuNumero' => '100A1',
            'cliente' => [
                'tipo' => 1,
                'documento' => '12345678909',
                'nome' => 'Ana',
                'endereco' => ['cep' => '01001000', 'estado' => 'SP'],
            ],
            'vencimento' => '2026-12-08T00:00:00',
            'valor' => 10.55,
            'multa' => ['valor' => 2, 'juros' => 0.03, 'data' => '2026-12-09T00:00:00'],
            'mensagem' => ['linha1' => 'Primeira', 'linha2' => 'Segunda'],
            'especie' => '6',
            'dataLimitePagamento' => '2027-01-07T00:00:00',
        ], $this->sent(1));
    }

    public function testOnlyWhatIsKnownIsSent(): void
    {
        $empresa = new Pagador('11222333000181', TipoDocumento::CNPJ, 'Empresa');
        $boleto = new NovoBoleto('1', '10.00', new DateTimeImmutable('2026-12-08'), $empresa);

        $this->assertEquals([
            'seuNumero' => '1',
            'cliente' => ['tipo' => 2, 'documento' => '11222333000181', 'nome' => 'Empresa'],
            'vencimento' => '2026-12-08T00:00:00',
            'valor' => 10,
        ], $boleto->toArray());
    }

    public function testSeuNumeroOnlyHasLettersAndNumbers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new NovoBoleto('100-A1', '10.00', new DateTimeImmutable(), new Pagador('1', TipoDocumento::CPF, 'Ana'));
    }

    #[DataProvider('unanswered')]
    public function testAnEmissionWithoutConfirmationIsUncertain(MockResponse $response): void
    {
        try {
            $this->cobranca([$response])->emitirBoleto(self::boleto());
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
        $this->expectExceptionMessage('BS2: Vencimento inválido');
        $this->cobranca([self::json([['tag' => 'vencimento', 'descricao' => 'Vencimento inválido']], 400)])
            ->emitirBoleto(self::boleto());
    }

    public function testConsultarBoleto(): void
    {
        $boleto = $this->cobranca([self::json(['item' => [
            'id' => self::ID,
            'status' => 4,
            'valor' => 10.5,
            'valorPago' => 10.71,
            'valorLiquidado' => 10.71,
            'pagamento' => '2026-12-09T00:00:00',
            'cancelamento' => null,
            'codigoBarras' => '2109',
        ]])])->consultarBoleto(self::ID);

        $this->assertSame(self::BOLETOS . '/' . self::ID, $this->requests[1]['url']);
        $this->assertSame(StatusBoleto::PAGO, $boleto->status);
        $this->assertSame(['10.50', '10.71', '10.71'], [
            $boleto->valor,
            $boleto->valorPago,
            $boleto->valorLiquidado,
        ]);
        $this->assertSame('2026-12-09', $boleto->dataPagamento?->format('Y-m-d'));
        $this->assertNull($boleto->dataCancelamento);
        $this->assertSame('2109', $boleto->codigoBarras);
    }

    public function testEncontrarBoletos(): void
    {
        $day = new DateTimeImmutable('2026-12-01');
        $cobranca = $this->cobranca([
            self::json(['itens' => [
                ['item' => ['id' => 'x', 'seuNumero' => '100A10']],
                ['item' => ['id' => self::ID, 'seuNumero' => '100A1', 'status' => 3]],
            ]]),
            self::json(['itens' => []]),
            self::json([]),
        ]);

        $boletos = $cobranca->encontrarBoletos('100A1', $day, $day);
        $this->assertCount(1, $boletos);
        $this->assertSame([self::ID, StatusBoleto::CANCELADO], [$boletos[0]->id, $boletos[0]->status]);
        parse_str((string) parse_url($this->requests[1]['url'], PHP_URL_QUERY), $query);
        $this->assertSame([
            'seuNumero' => '100A1',
            'emissaoInicial' => '2026-12-01T00:00:00',
            'emissaoFinal' => '2026-12-01T23:59:59',
            'limite' => '100',
        ], $query);
        $this->assertSame([], $cobranca->encontrarBoletos('100A1', $day, $day));

        // sem a lista, não dá para dizer que o boleto não existe
        $this->expectExceptionMessage('BS2: a resposta não tem a lista de boletos');
        $cobranca->encontrarBoletos('100A1', $day, $day);
    }

    public function testBaixarPdf(): void
    {
        $this->assertSame('%PDF-1.5', $this->cobranca([new MockResponse('%PDF-1.5')])->baixarPdf(self::ID));
        $this->assertSame(self::BOLETOS . '/' . self::ID . '/imprimivel', $this->requests[1]['url']);
    }

    public function testCancelarBoleto(): void
    {
        $cobranca = $this->cobranca([
            self::json(['solicitacaoId' => self::PEDIDO, 'status' => 1]),
            self::json(['solicitacaoId' => self::PEDIDO, 'status' => 3]),
        ]);

        $pedido = $cobranca->cancelarBoleto(self::ID, 'Pago em dinheiro');
        $this->assertSame([self::PEDIDO, StatusSolicitacao::AGUARDANDO], [$pedido->id, $pedido->status]);
        $url = self::BOLETOS . '/' . self::ID . '/solicitacoes/cancelamentos';
        $this->assertSame(['POST', $url], [$this->requests[1]['method'], $this->requests[1]['url']]);
        $this->assertSame(['justificativa' => 'Pago em dinheiro'], $this->sent(1));

        $pedido = $cobranca->consultarCancelamento(self::ID, self::PEDIDO);
        $this->assertSame(StatusSolicitacao::APROVADA, $pedido->status);
        $this->assertSame($url . '/' . self::PEDIDO, $this->requests[2]['url']);
    }

    public function testAlterarVencimento(): void
    {
        $cobranca = $this->cobranca([
            self::json(['solicitacaoId' => self::PEDIDO, 'status' => 1]),
            self::json(['solicitacaoId' => self::PEDIDO, 'status' => 2]),
        ]);

        $cobranca->alterarVencimento(self::ID, new DateTimeImmutable('2026-12-20'));
        $url = self::BOLETOS . '/' . self::ID . '/solicitacoes/novosvencimentos';
        $this->assertSame(['POST', $url], [$this->requests[1]['method'], $this->requests[1]['url']]);
        $this->assertSame(['vencimento' => '2026-12-20T00:00:00'], $this->sent(1));

        $pedido = $cobranca->consultarNovoVencimento(self::ID, self::PEDIDO);
        $this->assertSame(StatusSolicitacao::REPROVADO, $pedido->status);
        $this->assertSame($url . '/' . self::PEDIDO, $this->requests[2]['url']);
    }

    /** @param list<MockResponse> $responses */
    private function cobranca(array $responses): Bs2Cobranca
    {
        $token = self::json(['access_token' => 'token-1', 'expires_in' => 300]);
        $credenciais = new Credenciais('id', 'segredo', 'cobranca', usuario: new Usuario('ana', 'senha'));

        return (new Bs2Client($this->httpClient([$token, ...$responses]), $credenciais))->cobranca;
    }

    private static function boleto(): NovoBoleto
    {
        return new NovoBoleto(
            seuNumero: '100A1',
            valor: '10.55',
            vencimento: new DateTimeImmutable('2026-12-08'),
            pagador: new Pagador('12345678909', TipoDocumento::CPF, 'Ana', cep: '01001000', estado: 'SP'),
            dataLimitePagamento: new DateTimeImmutable('2027-01-07'),
            multa: new Multa('2.00', '0.03', new DateTimeImmutable('2026-12-09')),
            mensagem: ['Primeira', 'Segunda'],
            especie: Especie::DUPLICATA_DE_SERVICO,
        );
    }
}
