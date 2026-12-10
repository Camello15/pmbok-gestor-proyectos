<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Configuración auditable de un indicador del cuadro de mando.
 *
 * @property string $code
 * @property string $name
 * @property string $perspective
 * @property string $formula
 * @property ?float $goal
 * @property array<string, float|null>|null $thresholds
 * @property string $sense
 */
class KpiDefinition extends Model
{
    /** Perspectivas del CMI con su nombre visible. */
    public const PERSPECTIVES = [
        'financiera' => 'Financiera',
        'clientes_interesados' => 'Clientes e interesados',
        'procesos_internos' => 'Procesos internos',
        'aprendizaje_crecimiento' => 'Aprendizaje y crecimiento',
    ];

    public const SENSES = [
        'mas_es_mejor' => 'Más es mejor',
        'menos_es_mejor' => 'Menos es mejor',
    ];

    /**
     * Indicadores que el CMI calcula y a los que se puede asignar meta y umbrales,
     * con la perspectiva fija en la que los agrupa ScorecardService.
     *
     * @var array<string, array{perspective: string, label: string}>
     */
    public const CATALOG = [
        'cpi' => ['perspective' => 'financiera', 'label' => 'CPI'],
        'desviacion_ac_pv' => ['perspective' => 'financiera', 'label' => 'Desviación (AC − PV)/PV'],
        'eac' => ['perspective' => 'financiera', 'label' => 'EAC'],
        'bac' => ['perspective' => 'financiera', 'label' => 'BAC'],
        'vac' => ['perspective' => 'financiera', 'label' => 'VAC'],
        'porcentaje_entregables_aceptados' => ['perspective' => 'clientes_interesados', 'label' => 'Entregables aceptados (%)'],
        'satisfaccion_sponsor' => ['perspective' => 'clientes_interesados', 'label' => 'Satisfacción del sponsor (1-5)'],
        'incidentes_abiertos_cliente' => ['perspective' => 'clientes_interesados', 'label' => 'Incidentes abiertos del cliente'],
        'spi' => ['perspective' => 'procesos_internos', 'label' => 'SPI'],
        'porcentaje_hitos_a_tiempo' => ['perspective' => 'procesos_internos', 'label' => 'Hitos cumplidos a tiempo (%)'],
        'cambios_aprobados' => ['perspective' => 'procesos_internos', 'label' => 'Cambios aprobados'],
        'cambios_rechazados' => ['perspective' => 'procesos_internos', 'label' => 'Cambios rechazados'],
        'riesgos_altos_abiertos' => ['perspective' => 'procesos_internos', 'label' => 'Riesgos altos abiertos'],
        'lecciones_registradas' => ['perspective' => 'aprendizaje_crecimiento', 'label' => 'Lecciones registradas'],
        'horas_capacitacion' => ['perspective' => 'aprendizaje_crecimiento', 'label' => 'Horas de capacitación'],
        'rotacion_porcentaje' => ['perspective' => 'aprendizaje_crecimiento', 'label' => 'Rotación del equipo (%)'],
    ];

    protected $connection = 'mongodb';

    protected $table = 'kpi_definitions';

    protected $fillable = ['code', 'name', 'perspective', 'formula', 'goal', 'thresholds', 'sense'];

    protected function casts(): array
    {
        return ['goal' => 'float', 'thresholds' => 'array'];
    }

    /** Indica si el código y la perspectiva coinciden con el catálogo; si no, el CMI no aplica la definición. */
    public function isApplicable(): bool
    {
        return (self::CATALOG[$this->code]['perspective'] ?? null) === $this->perspective;
    }
}
