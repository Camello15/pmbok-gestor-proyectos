<?php

namespace App\Enums;

/**
 * Los 8 dominios de desempeño del PMBOK 7.
 */
enum PerformanceDomain: string
{
    case Interesados = 'interesados';
    case Equipo = 'equipo';
    case EnfoqueCicloVida = 'enfoque_ciclo_vida';
    case Planificacion = 'planificacion';
    case TrabajoProyecto = 'trabajo_proyecto';
    case Entrega = 'entrega';
    case Medicion = 'medicion';
    case Incertidumbre = 'incertidumbre';

    public function label(): string
    {
        return match ($this) {
            self::Interesados => 'Interesados',
            self::Equipo => 'Equipo',
            self::EnfoqueCicloVida => 'Enfoque de desarrollo y ciclo de vida',
            self::Planificacion => 'Planificación',
            self::TrabajoProyecto => 'Trabajo del proyecto',
            self::Entrega => 'Entrega',
            self::Medicion => 'Medición',
            self::Incertidumbre => 'Incertidumbre',
        };
    }
}
