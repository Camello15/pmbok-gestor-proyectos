<?php

namespace App\Enums;

/**
 * Fases del ciclo de vida (PMBOK 7). El orden de los casos es el orden obligatorio.
 */
enum Phase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoControl = 'seguimiento_control';
    case Cierre = 'cierre';

    public function label(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::SeguimientoControl => 'Seguimiento y control',
            self::Cierre => 'Cierre',
        };
    }

    public function order(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function next(): ?self
    {
        return self::cases()[$this->order()] ?? null;
    }

    public function isLast(): bool
    {
        return $this->next() === null;
    }
}
