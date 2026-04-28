<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New_       = 'new';
    case Contacted  = 'contacted';
    case Qualified  = 'qualified';
    case Scheduled  = 'scheduled';   // Cita agendada — ver LeadController::scheduleAppointment.
    case Won        = 'won';
    case Lost       = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New_       => 'Nuevo',
            self::Contacted  => 'Contactado',
            self::Qualified  => 'Calificado',
            self::Scheduled  => 'Cita agendada',
            self::Won        => 'Ganado',
            self::Lost       => 'Perdido',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::New_       => 'chip chip--warn',
            self::Contacted  => 'chip chip--info',
            self::Qualified  => 'chip chip--published',
            self::Scheduled  => 'chip chip--info',
            self::Won        => 'chip chip--published',
            self::Lost       => 'chip chip--deleted',
        };
    }

    /**
     * Transiciones permitidas desde admin. Diseño lineal pero con escapes
     * a `lost` desde cualquier estado activo.
     *
     * `scheduled` no aparece en estas transiciones genéricas — se llega ahí
     * solo vía la acción dedicada "Generar cita" (LeadController::scheduleAppointment),
     * que crea un appointment + transiciona el lead atómicamente. Esto evita
     * leads con status `scheduled` sin cita asociada.
     *
     * @return list<self>
     */
    public function allowedTransitionsFromAdmin(): array
    {
        return match ($this) {
            self::New_       => [self::Contacted, self::Lost],
            self::Contacted  => [self::Qualified, self::Won, self::Lost],
            self::Qualified  => [self::Won, self::Lost],
            self::Scheduled  => [self::Won, self::Lost],
            // Won/Lost son terminales en MVP.
            self::Won, self::Lost => [],
        };
    }

    /**
     * Estados desde los cuales se puede generar una cita. Solo se permite
     * agendar después de haber contactado al cliente — antes de eso, no
     * tiene sentido (el lead todavía no es real).
     *
     * @return list<self>
     */
    public static function statesAllowingScheduling(): array
    {
        return [self::Contacted, self::Qualified];
    }

    public function canScheduleAppointment(): bool
    {
        return in_array($this, self::statesAllowingScheduling(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
