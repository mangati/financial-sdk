<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types;

/** As situações conhecidas de um boleto; a API pode devolver outras. */
enum Situacao: string
{
    case EM_PROCESSO_VALIDACAO = 'EmProcessoValidacao';
    case ERRO_VALIDACAO = 'ErroValidacao';
    case REGISTRADO = 'Registrado';
    case FALHA_REGISTRO = 'FalhaRegistro';
    case CANCELAMENTO_SOLICITADO = 'CancelamentoSolicitado';
    case CANCELADO = 'Cancelado';
    case LIQUIDADO = 'Liquidado';
    case FALHA_LIQUIDACAO = 'FalhaLiquidacao';
}
