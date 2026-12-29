<?php

declare(strict_types=1);

namespace Mangati\Bs2\Tests;

use InvalidArgumentException;
use Mangati\Bs2\Bs2Client;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\Usuario;
use Mangati\Bs2\Token\RefreshTokenStoreInterface;
use Mangati\Financial\Exception\ApiException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CredenciaisTest extends TestCase
{
    use RecordingHttpClientTrait;

    public function testTheRefreshTokenIsReplacedAtEachUse(): void
    {
        $refreshTokens = self::refreshTokens('refresh-1');
        $credenciais = new Credenciais('id', 'segredo', 'cobranca', refreshTokens: $refreshTokens);
        $boleto = static fn (): MockResponse => self::json(['item' => ['id' => '1']]);
        $client = new Bs2Client($this->httpClient([
            self::json(['access_token' => 'token-1', 'expires_in' => 300, 'refresh_token' => 'refresh-2']),
            $boleto(),
            new MockResponse('', ['http_code' => 401]),
            self::json(['access_token' => 'token-2', 'expires_in' => 300, 'refresh_token' => 'refresh-3']),
            $boleto(),
        ]), $credenciais);

        $client->cobranca->consultarBoleto('1');
        $this->assertSame('refresh-2', $refreshTokens->get());
        $client->cobranca->consultarBoleto('1');
        $this->assertSame('refresh-3', $refreshTokens->get());

        $this->assertSame(
            'grant_type=refresh_token&refresh_token=refresh-1&scope=cobranca',
            $this->requests[0]['options']['body'],
        );
        $this->assertSame(
            'grant_type=refresh_token&refresh_token=refresh-2&scope=cobranca',
            $this->requests[3]['options']['body'],
        );
    }

    public function testARefusedRefreshTokenIsKept(): void
    {
        $refreshTokens = self::refreshTokens('refresh-1');
        $client = new Bs2Client(
            $this->httpClient([new MockResponse('', ['http_code' => 400])]),
            new Credenciais('id', 'segredo', 'cobranca', refreshTokens: $refreshTokens),
        );

        try {
            $client->cobranca->consultarBoleto('1');
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertFalse($e->isUncertain);
            $this->assertSame('refresh-1', $refreshTokens->get());
        }
    }

    public function testTheUserAndPassword(): void
    {
        $client = new Bs2Client($this->httpClient([
            self::json(['access_token' => 'token-1', 'expires_in' => 300, 'refresh_token' => 'ignorado']),
            self::json(['item' => ['id' => '1']]),
        ]), new Credenciais('id', 'segredo', 'cobranca', usuario: new Usuario('ana', 'senha')));
        $client->cobranca->consultarBoleto('1');

        $this->assertSame(
            'grant_type=password&username=ana&password=senha&scope=cobranca',
            $this->requests[0]['options']['body'],
        );
        $this->assertContains('Authorization: Bearer token-1', $this->requests[1]['options']['headers']);
    }

    public function testOneOrTheOther(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Credenciais('id', 'segredo', 'x', null, self::refreshTokens('r'), new Usuario('ana', 'senha'));
    }

    private static function refreshTokens(string $first): RefreshTokenStoreInterface
    {
        return new class ($first) implements RefreshTokenStoreInterface {
            public function __construct(private string $refreshToken)
            {
            }

            public function get(): string
            {
                return $this->refreshToken;
            }

            public function save(string $refreshToken): void
            {
                $this->refreshToken = $refreshToken;
            }
        };
    }
}
