<?php

declare(strict_types=1);

namespace Mangati\Bs2\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Mangati\Bs2\Bs2Client;
use Mangati\Bs2\Bs2Pix;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\Pagador;
use Mangati\Bs2\Dto\Pix\Juros;
use Mangati\Bs2\Dto\Pix\Multa;
use Mangati\Bs2\Dto\Pix\NovaCobranca;
use Mangati\Bs2\Types\Pix\ModalidadeJuros;
use Mangati\Bs2\Types\Pix\ModalidadeMulta;
use Mangati\Bs2\Types\Pix\StatusCobranca;
use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Financial\Exception\ApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class Bs2PixTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const TXID = 'fatura100abcdefghijklmnopq';
    private const API = 'https://api.bs2.com/pix/direto/forintegration/v1';
    private const CHAVE = '123e4567-e89b-12d3-a456-426655440000';

    public function testCriarCobranca(): void
    {
        $cobranca = $this->pix([self::json([
            'qrCode' => '000201',
            'txId' => self::TXID,
            'status' => 'ATIVA',
            'valor' => ['original' => 10.55],
        ], 201)])->criarCobranca(self::cobranca());

        $this->assertSame([self::TXID, StatusCobranca::ATIVA, '10.55', '000201'], [
            $cobranca->txId,
            $cobranca->status,
            $cobranca->valor,
            $cobranca->qrCode,
        ]);
        $this->assertSame(
            ['POST', self::API . '/qrcodes/dinamico-vencimento/' . self::TXID],
            [$this->requests[1]['method'], $this->requests[1]['url']],
        );
        $this->assertEquals(['txId' => self::TXID] + self::enviada(), $this->sent(1));
    }

    #[DataProvider('unanswered')]
    public function testACreationWithoutConfirmationIsUncertain(MockResponse $response): void
    {
        try {
            $this->pix([$response])->criarCobranca(self::cobranca());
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
        yield 'without the QR code' => [self::json(['status' => 'ATIVA'])];
    }

    public function testARefusalIsExplained(): void
    {
        $this->expectExceptionMessage('BS2: Chave inválida');
        $this->pix([self::json([['tag' => 'chave', 'descricao' => 'Chave inválida']], 400)])
            ->criarCobranca(self::cobranca());
    }

    #[DataProvider('invalidTxIds')]
    public function testAnInvalidTxIdIsRefused(string $txId): void
    {
        $this->expectException(InvalidArgumentException::class);
        new NovaCobranca($txId, self::CHAVE, '10.00', new DateTimeImmutable());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidTxIds(): iterable
    {
        yield 'short' => [str_repeat('a', 25)];
        yield 'long' => [str_repeat('a', 36)];
        yield 'symbols' => [str_repeat('a', 25) . '-1'];
    }

    public function testConsultarCobranca(): void
    {
        $pix = $this->pix([
            self::json([
                'status' => 'CONCLUIDA',
                'valor' => ['original' => 10.55],
                'pix' => [['endToEndId' => 'E1', 'valor' => 10.76, 'horario' => '2026-12-09T13:17:23Z']],
            ]),
            new MockResponse('', ['http_code' => 204]),
        ]);

        $cobranca = $pix->consultarCobranca(self::TXID);
        $this->assertSame(self::API . '/cob/' . self::TXID, $this->requests[1]['url']);
        $this->assertSame(StatusCobranca::CONCLUIDA, $cobranca?->status);
        $this->assertCount(1, $cobranca->pix);
        $this->assertSame(['E1', '10.76', '2026-12-09T13:17:23+00:00'], [
            $cobranca->pix[0]->endToEndId,
            $cobranca->pix[0]->valor,
            $cobranca->pix[0]->horario?->format(DATE_ATOM),
        ]);
        $this->assertNull($pix->consultarCobranca(self::TXID));
    }

    public function testConsultarQrCode(): void
    {
        $pix = $this->pix([
            self::json(['items' => [
                ['txId' => 'outro', 'qrCode' => 'x'],
                ['txId' => self::TXID, 'qrCode' => '000201'],
            ]]),
            new MockResponse('', ['http_code' => 204]),
        ]);

        $this->assertSame('000201', $pix->consultarQrCode(self::TXID));
        $this->assertSame(self::API . '/qrcodes?TxId=' . self::TXID, $this->requests[1]['url']);
        $this->assertNull($pix->consultarQrCode(self::TXID));
    }

    public function testAlterarCobranca(): void
    {
        $this->pix([self::json(['status' => 'ATIVA'])])->alterarCobranca(self::cobranca());

        $this->assertSame(
            ['PATCH', self::API . '/cobv/' . self::TXID],
            [$this->requests[1]['method'], $this->requests[1]['url']],
        );
        $this->assertEquals(['status' => 'ATIVA'] + self::enviada(), $this->sent(1));
    }

    public function testCancelarCobranca(): void
    {
        $removida = 'REMOVIDA_PELO_USUARIO_RECEBEDOR';
        $cobranca = $this->pix([self::json(['status' => $removida])])->cancelarCobranca(self::TXID);

        $this->assertSame(StatusCobranca::REMOVIDA_PELO_USUARIO_RECEBEDOR, $cobranca->status);
        $this->assertSame(
            ['PATCH', self::API . '/cobv/' . self::TXID],
            [$this->requests[1]['method'], $this->requests[1]['url']],
        );
        $this->assertSame(['status' => $removida], $this->sent(1));
    }

    /** @param list<MockResponse> $responses */
    private function pix(array $responses): Bs2Pix
    {
        $token = self::json(['access_token' => 'token-1', 'expires_in' => 300]);

        return (new Bs2Client(
            $this->httpClient([$token, ...$responses]),
            new Credenciais('id', 'segredo', 'pix'),
        ))->pix;
    }

    private static function cobranca(): NovaCobranca
    {
        return new NovaCobranca(
            txId: self::TXID,
            chave: self::CHAVE,
            valor: '10.55',
            vencimento: new DateTimeImmutable('2026-12-08'),
            devedor: new Pagador('12345678909', TipoDocumento::CPF, 'Ana', logradouro: 'Rua A', numero: '10'),
            multa: new Multa(ModalidadeMulta::PERCENTUAL, '2.00'),
            juros: new Juros(ModalidadeJuros::PERCENTUAL_AO_MES_DIAS_CORRIDOS, '1.00'),
            solicitacaoPagador: 'Fatura 100',
        );
    }

    /** @return array<string, mixed> */
    private static function enviada(): array
    {
        return [
            'calendario' => ['dataDeVencimento' => '2026-12-08T00:00:00', 'validadeAposVencimento' => 30],
            'valor' => [
                'original' => 10.55,
                'multa' => ['modalidade' => 'Percentual', 'valorPerc' => 2],
                'juros' => ['modalidade' => 'PercentualAoMesDiasCorridos', 'valorPerc' => 1],
            ],
            'chave' => self::CHAVE,
            'devedor' => ['cpf' => '12345678909', 'nome' => 'Ana', 'logradouro' => 'Rua A, 10'],
            'solicitacaoPagador' => 'Fatura 100',
        ];
    }
}
