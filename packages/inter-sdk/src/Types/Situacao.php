<?php

declare(strict_types=1);

namespace Mangati\Inter\Types;

enum Situacao: string
{
    case EM_PROCESSAMENTO = 'EM_PROCESSAMENTO';
    case A_RECEBER = 'A_RECEBER';
    case ATRASADO = 'ATRASADO';
    case RECEBIDO = 'RECEBIDO';
    /** Baixado manualmente no Inter. */
    case MARCADO_RECEBIDO = 'MARCADO_RECEBIDO';
    case CANCELADO = 'CANCELADO';
    case EXPIRADO = 'EXPIRADO';
    case FALHA_EMISSAO = 'FALHA_EMISSAO';
    case PROTESTO = 'PROTESTO';
}
