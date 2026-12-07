<?php

namespace App\Enums;

enum Role: string
{
    case Superadmin = 'superadmin';
    case Gerente = 'gerente';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin (líder de la PMO)',
            self::Gerente => 'Administrador (gerente de proyecto)',
        };
    }
}
