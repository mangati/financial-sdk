<?php

declare(strict_types=1);

namespace Mangati\Inter\Types;

/** Cada ambiente tem suas próprias aplicações (client id e certificado). */
enum Ambiente: string
{
    case SANDBOX = 'sandbox';
    case PRODUCAO = 'producao';

    public function apiUrl(): string
    {
        return match ($this) {
            self::SANDBOX => 'https://cdpj-sandbox.partners.uatinter.co',
            self::PRODUCAO => 'https://cdpj.partners.bancointer.com.br',
        };
    }
}
