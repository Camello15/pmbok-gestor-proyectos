<?php

namespace App\Support;

/**
 * Formato de los valores de los indicadores en pantalla y en el PDF del CMI.
 * Los decimales se muestran con 2 cifras (CPI 0.84 en lugar de 0.84250875777052);
 * enteros, textos y nulos se dejan como están.
 */
class KpiFormat
{
    public static function value(mixed $value, string $empty = 'Sin datos verificables'): string
    {
        return match (true) {
            $value === null => $empty,
            is_float($value) && floor($value) !== $value => number_format($value, 2),
            is_float($value), is_int($value) => number_format($value),
            is_array($value) => json_encode(array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $value), JSON_UNESCAPED_UNICODE) ?: '',
            is_bool($value) => $value ? 'Sí' : 'No',
            default => (string) $value,
        };
    }
}
