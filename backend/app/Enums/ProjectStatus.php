<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Activo = 'activo';
    case Archivado = 'archivado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Archivado => 'Archivado',
        };
    }
}