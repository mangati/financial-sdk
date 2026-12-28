<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types;

/** Cada ambiente tem suas próprias aplicações (client id e scope). */
enum Ambiente: string
{
    case HOMOLOGACAO = 'homologacao';
    case PRODUCAO = 'producao';

    public function apiUrl(): string
    {
        return match ($this) {
            self::HOMOLOGACAO => 'https://apihmz.bancobonsucesso.com.br',
            self::PRODUCAO => 'https://api.bs2.com',
        };
    }
}
