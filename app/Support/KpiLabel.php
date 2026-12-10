<?php

namespace App\Support;

use App\Models\KpiDefinition;

/**
 * Nombre visible de perspectivas e indicadores del CMI (Spec 010).
 * Complementa a KpiFormat, que formatea los valores.
 */
final class KpiLabel
{
    /** @var array<string, string> */
    private const EXTRA = [
        'ac' => 'AC (costo real)',
        'entregables_aceptados' => 'Entregables aceptados',
        'entregables_presentados' => 'Entregables presentados',
        'entregables_total' => 'Entregables totales',
        'encuestas_sponsor' => 'Encuestas al sponsor',
        'hitos' => 'Hitos',
        'hitos_no_iniciados' => 'Hitos no iniciados',
        'hitos_en_curso' => 'Hitos en curso',
        'hitos_completados_con_evidencia' => 'Hitos completados con evidencia',
        'hitos_a_tiempo' => 'Hitos a tiempo',
        'hitos_evaluables_a_fecha_corte' => 'Hitos evaluables al corte',
        'fecha_corte_hitos' => 'Fecha de corte de hitos',
        'bajas_registradas' => 'Bajas registradas',
    ];

    /** @var list<string> */
    private const ACRONYMS = ['ac', 'pv', 'ev', 'eac', 'bac', 'vac', 'cpi', 'spi', 'etc', 'tcpi'];

    public static function for(string $key): string
    {
        if (isset(KpiDefinition::PERSPECTIVES[$key])) {
            return KpiDefinition::PERSPECTIVES[$key];
        }
        if (isset(KpiDefinition::CATALOG[$key])) {
            return KpiDefinition::CATALOG[$key]['label'];
        }
        if (isset(self::EXTRA[$key])) {
            return self::EXTRA[$key];
        }

        $words = array_map(
            static fn (string $word): string => in_array($word, self::ACRONYMS, true) ? strtoupper($word) : $word,
            explode('_', $key),
        );

        return ucfirst(implode(' ', $words));
    }
}
