<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner  = 'owner';
    case Admin  = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function canPublish(): bool
    {
        return match ($this) {
            self::Owner, self::Admin => true,
            default                  => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner  => 'Propietario',
            self::Admin  => 'Administrador',
            self::Editor => 'Editor',
            self::Viewer => 'Visualizador',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
