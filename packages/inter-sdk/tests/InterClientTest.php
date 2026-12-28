<?php

declare(strict_types=1);

namespace Mangati\Inter\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Mangati\Financial\Exception\ApiException;
use Mangati\Inter\Dto\Cobranca;
use Mangati\Inter\Dto\Credenciais;
use Mangati\Inter\Dto\Mora;
use Mangati\Inter\Dto\Multa;
use Mangati\Inter\Dto\NovaCobranca;
use Mangati\Inter\Dto\Pagador;
use Mangati\Inter\InterClient;
use Mangati\Inter\Types\FormaRecebimento;
use Mangati\Inter\Types\Situacao;
use Mangati\Inter\Types\TipoPessoa;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class InterClientTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const CODIGO = '183e982a-34e5-4bc0-9643-def5432a0001';
    private const COBRANCAS = 'https://cdpj.partners.bancointer.com.br/cobranca/v3/cobrancas';

    public function testEmitirCobranca(): void
    {
        $client = $this->client([self::token(), self::json(['codigoSolicitacao' => self::CODIGO])]);

        $this->assertSame(self::CODIGO, $client->emitirCobranca(self::cobranca(['Linha A', 'Linha B'])));
        [$token, $emit] = $this->requests;
        $this->assertSame('https://cdpj.partners.bancointer.com.br/oauth/v2/token', $token['url']);
        $this->assertStringContainsString('boleto-cobranca.read+boleto-cobranca.write', $token['options']['body']);
        foreach ($this->requests as $request) {
            $this->assertSame('/app.crt', $request['options']['local_cert']);
            $this->assertSame('/app.key', $request['options']['local_pk']);
        }
        $this->assertSame(['POST', self::COBRANCAS], [$emit['method'], $emit['url']]);
        $this->assertContains('Authorization: Bearer token-1', $emit['options']['headers']);
        $this->assertContains('x-conta-corrente: 12345678', $emit['options']['headers']);
        $this->assertEquals([
            'seuNumero' => '100',
            'valorNominal' => 10.55,
            'dataVencimento' => '2026-12-08',
            'numDiasAgenda' => 0,
            'pagador' => [
                'cpfCnpj' => '12345678909',
                'tipoPessoa' => 'FISICA',
                'nome' => 'Ana',
                'endereco' => 'Rua A',
                'cidade' => 'São Paulo',
                'uf' => 'SP',
                'cep' => '01000000',
            ],
            'multa' => ['codigo' => 'PERCENTUAL', 'taxa' => 2],
            'mora' => ['codigo' => 'VALORDIA', 'valor' => 0.5],
            'mensagem' => ['linha1' => 'Linha A', 'linha2' => 'Linha B'],
            'formasRecebimento' => ['BOLETO', 'PIX'],
        ], $this->sent(1));
    }

    public function testTheMessageHasALimitOfLines(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::cobranca(['1', '2', '3', '4', '5', '6']);
    }

    public function testConsultarCobranca(): void
    {
        $cobranca = $this->client([self::token(), self::json([
            'cobranca' => [
                'situacao' => 'RECEBIDO',
                'seuNumero' => '100',
                'dataSituacao' => '2026-12-03',
                'valorNominal' => 10.5,
                'valorTotalRecebido' => '10.71',
                'origemRecebimento' => 'PIX',
            ],
            'boleto' => ['nossoNumero' => '12345678', 'linhaDigitavel' => '077', 'codigoBarras' => '078'],
            'pix' => ['txid' => 'txid-1', 'pixCopiaECola' => '000201'],
        ])])->consultarCobranca(self::CODIGO);

        $this->assertSame(self::COBRANCAS . '/' . self::CODIGO, $this->requests[1]['url']);
        $this->assertSame(Situacao::RECEBIDO, $cobranca->situacao);
        $this->assertSame('2026-12-03T00:00:00-03:00', $cobranca->dataSituacao?->format(DATE_ATOM));
        $this->assertSame('10.50', $cobranca->valorNominal);
        $this->assertSame('10.71', $cobranca->valorTotalRecebido);
        $this->assertSame(FormaRecebimento::PIX, $cobranca->origemRecebimento);
        $this->assertSame(['12345678', '077', '078'], [
            $cobranca->nossoNumero,
            $cobranca->linhaDigitavel,
            $cobranca->codigoBarras,
        ]);
        $this->assertSame(['txid-1', '000201'], [$cobranca->txid, $cobranca->pixCopiaECola]);
    }

    public function testBaixarPdf(): void
    {
        $client = $this->client([self::token(), self::json(['pdf' => base64_encode('%PDF-1.5')]), self::json([])]);

        $this->assertSame('%PDF-1.5', $client->baixarPdf(self::CODIGO));
        $this->assertSame(self::COBRANCAS . '/' . self::CODIGO . '/pdf', $this->requests[1]['url']);

        $this->expectExceptionMessage('Inter: a resposta não tem o PDF');
        $client->baixarPdf(self::CODIGO);
    }

    public function testCancelarCobranca(): void
    {
        $client = $this->client([self::token(), new MockResponse('', ['http_code' => 202])]);
        $client->cancelarCobranca(self::CODIGO, 'Segunda via');

        $this->assertSame(self::COBRANCAS . '/' . self::CODIGO . '/cancelar', $this->requests[1]['url']);
        $this->assertSame(['motivoCancelamento' => 'Segunda via'], $this->sent(1));
    }

    public function testARefusalShowsTheViolations(): void
    {
        $refusal = self::json([
            'title' => 'Dados inválidos.',
            'detail' => 'Verifique os dados.',
            'violacoes' => [['razao' => 'CEP inválido', 'propriedade' => 'pagador.cep']],
        ], 400);

        $this->expectExceptionMessage('Inter: Verifique os dados. CEP inválido (pagador.cep)');
        $this->client([self::token(), $refusal])->emitirCobranca(self::cobranca());
    }

    public function testAnEmissionWithoutAnswerIsUncertain(): void
    {
        $client = $this->client([self::token(), new MockResponse('', ['error' => 'timeout'])]);
        try {
            $client->emitirCobranca(self::cobranca());
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertTrue($e->isUncertain);
        }
    }

    public function testTheWebhookIsRegisteredReadAndRemoved(): void
    {
        $client = $this->client([
            self::token(),
            new MockResponse('', ['http_code' => 204]),
            self::json(['webhookUrl' => 'https://app.test/inter', 'criacao' => '2026-12-01T10:00:00Z']),
            new MockResponse('', ['http_code' => 204]),
            self::json(['title' => 'Não encontrado'], 404),
        ]);

        $client->cadastrarWebhook('https://app.test/inter');
        $this->assertSame('https://app.test/inter', $client->consultarWebhook());
        $client->removerWebhook();
        $this->assertNull($client->consultarWebhook());

        $this->assertSame(['webhookUrl' => 'https://app.test/inter'], $this->sent(1));
        $this->assertSame(
            ['POST', 'PUT', 'GET', 'DELETE', 'GET'],
            array_column($this->requests, 'method'),
            'one token for them all',
        );
        $this->assertSame(self::COBRANCAS . '/webhook', $this->requests[3]['url']);
    }

    public function testTheChargesOfAWebhook(): void
    {
        $cobrancas = Cobranca::fromWebhook((string) json_encode([
            ['codigoSolicitacao' => 'a', 'situacao' => 'RECEBIDO', 'dataHoraSituacao' => '2026-12-03T10:00:00-03:00'],
            ['codigoSolicitacao' => 'b', 'situacao' => 'EXPIRADO'],
            ['outro' => 'x'],
        ]));

        $this->assertSame(['a', 'b'], array_column($cobrancas, 'codigoSolicitacao'));
        $this->assertSame(Situacao::RECEBIDO, $cobrancas[0]->situacao);
        $this->assertSame('2026-12-03T10:00:00-03:00', $cobrancas[0]->dataSituacao?->format(DATE_ATOM));
        $this->assertSame([], Cobranca::fromWebhook('nada'));
    }

    /** @param list<MockResponse> $responses */
    private function client(array $responses): InterClient
    {
        $credenciais = new Credenciais('id', 'segredo', '/app.crt', '/app.key', '12345678');

        return new InterClient($this->httpClient($responses), $credenciais);
    }

    private static function token(): MockResponse
    {
        return self::json(['access_token' => 'token-1', 'token_type' => 'Bearer', 'expires_in' => 3600]);
    }

    /** @param list<string> $mensagem */
    private static function cobranca(array $mensagem = []): NovaCobranca
    {
        return new NovaCobranca(
            seuNumero: '100',
            valorNominal: '10.55',
            dataVencimento: new DateTimeImmutable('2026-12-08'),
            numDiasAgenda: 0,
            pagador: new Pagador('12345678909', TipoPessoa::FISICA, 'Ana', 'Rua A', 'São Paulo', 'SP', '01000000'),
            multa: Multa::percentual('2.00'),
            mora: Mora::valorDia('0.50'),
            mensagem: $mensagem,
        );
    }
}
