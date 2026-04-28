<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending   = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'Pendiente',
            self::Completed => 'Realizada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Pending   => 'chip chip--warn',
            self::Completed => 'chip chip--published',
            self::Cancelled => 'chip chip--deleted',
        };
    }

    /**
     * En MVP las únicas transiciones permitidas son pending → completed
     * y pending → cancelled. El flujo de aceptar/rechazar con notificación
     * al cliente es fase 2 (ver crm-future-suggestions.md).
     *
     * @return list<self>
     */
    public function allowedTransitionsFromAdmin(): array
    {
        return match ($this) {
            self::Pending => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
