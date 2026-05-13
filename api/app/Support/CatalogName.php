<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalização de nomes de catálogo para comparação (unicidade case-insensitive + trim).
 * Alinhar com SQL: lower(trim(coluna)) nas queries e índices únicos.
 */
final class CatalogName
{
    public static function normalized(string $name): string
    {
        return mb_strtolower(trim($name), 'UTF-8');
    }
}
