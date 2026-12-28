<?php

declare(strict_types=1);

namespace Mangati\Financial\Util;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

/**
 * Lê os campos de um JSON sem confiar no tipo deles, e converte valores.
 *
 * @internal
 */
final class Data
{
    /** As datas dos bancos sem fuso são do horário de Brasília. */
    private const TIMEZONE = 'America/Sao_Paulo';
    private const DECIMAL = '/^\d+(\.\d+)?$/';

    /** @param array<mixed> $data */
    public static function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && '' !== $value ? $value : null;
    }

    /** @param array<mixed> $data */
    public static function int(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_int($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function object(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /** @param array<mixed> $data */
    public static function date(array $data, string $key): ?DateTimeImmutable
    {
        $value = self::string($data, $key);
        if (null === $value) {
            return null;
        }
        // o PHP só lê até 6 casas de fração de segundo
        $value = (string) preg_replace('/(\.\d{6})\d+/', '$1', $value);
        try {
            return new DateTimeImmutable($value, new DateTimeZone(self::TIMEZONE));
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Um valor em reais, com duas casas: "10.50".
     *
     * @param array<mixed> $data
     */
    public static function decimal(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : null;
    }

    /** O número que as APIs esperam no JSON para "10.50". */
    public static function number(string $decimal): float
    {
        return 1 === preg_match(self::DECIMAL, $decimal)
            ? (float) $decimal
            : throw new InvalidArgumentException(sprintf('Valor inválido: "%s". Use o formato "10.50".', $decimal));
    }

    /**
     * Sem os campos não informados.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function filled(array $data): array
    {
        return array_filter($data, static fn (mixed $value): bool => !in_array($value, [null, '', []], true));
    }
}
