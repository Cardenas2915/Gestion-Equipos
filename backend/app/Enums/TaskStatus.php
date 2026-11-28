<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case EnRevision = 'en_revision';
    case Completada = 'completada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::EnRevision => 'En revisión',
            self::Completada => 'Completada',
        };
    }

     /**
     * Estados a los que se puede pasar desde el estado actual.
     * Es el "mapa" de caminos permitidos del flujo de trabajo.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnProgreso],
            self::EnProgreso => [self::Pendiente, self::EnRevision],
            self::EnRevision => [self::EnProgreso, self::Completada],
            self::Completada => [self::EnProgreso],
        };
    }

    /**
     * Validacion para no permitir transiciones de estado inválidas.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}