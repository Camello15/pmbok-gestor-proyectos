<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Activo = 'activo';
    case Suspendido = 'suspendido';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Suspendido => 'Suspendido',
            self::Cerrado => 'Cerrado',
        };
    }
}
