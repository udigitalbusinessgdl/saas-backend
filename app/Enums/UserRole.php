<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner         = 'owner';
    case Admin         = 'admin';
    case Editor        = 'editor';
    case Viewer        = 'viewer';
    case LocationAdmin = 'location_admin';

    public function canPublish(): bool
    {
        return match ($this) {
            self::Owner, self::Admin => true,
            default                  => false,
        };
    }

    public function canCreate(): bool
    {
        return match ($this) {
            self::Owner, self::Admin, self::Editor => true,
            default                                => false,
        };
    }

    public function canEdit(): bool
    {
        return match ($this) {
            self::Owner, self::Admin, self::Editor => true,
            // location_admin puede editar pero solo flags de su sucursal — esa restricción vive en policies, no en el rol
            self::LocationAdmin                    => true,
            default                                => false,
        };
    }

    public function canDelete(): bool
    {
        return match ($this) {
            self::Owner, self::Admin => true,
            default                  => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner         => 'Propietario',
            self::Admin         => 'Administrador',
            self::Editor        => 'Editor',
            self::Viewer        => 'Visualizador',
            self::LocationAdmin => 'Encargado de sucursal',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
