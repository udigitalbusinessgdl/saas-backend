<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New_       = 'new';
    case Contacted  = 'contacted';
    case Qualified  = 'qualified';
    case Won        = 'won';
    case Lost       = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New_       => 'Nuevo',
            self::Contacted  => 'Contactado',
            self::Qualified  => 'Calificado',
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
            self::Won        => 'chip chip--published',
            self::Lost       => 'chip chip--deleted',
        };
    }

    /**
     * Transiciones permitidas desde admin. Diseño lineal pero con escapes
     * a `lost` desde cualquier estado activo.
     *
     * @return list<self>
     */
    public function allowedTransitionsFromAdmin(): array
    {
        return match ($this) {
            self::New_       => [self::Contacted, self::Lost],
            self::Contacted  => [self::Qualified, self::Won, self::Lost],
            self::Qualified  => [self::Won, self::Lost],
            // Won/Lost son terminales en MVP.
            self::Won, self::Lost => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
