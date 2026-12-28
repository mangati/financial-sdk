<?php

declare(strict_types=1);

namespace Mangati\Financial\Token;

/**
 * Onde os tokens de acesso ficam enquanto valem.
 *
 * Implemente com um cache compartilhado quando houver mais de um processo,
 * de preferência criptografado: no BS2, cada token novo invalida o anterior.
 */
interface TokenStoreInterface
{
    /**
     * O token guardado em $key ou, se não houver um válido, o que $create criar.
     *
     * @param callable(): AccessToken $create
     */
    public function get(string $key, callable $create): AccessToken;

    public function delete(string $key): void;
}
