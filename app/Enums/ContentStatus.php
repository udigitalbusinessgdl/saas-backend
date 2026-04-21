<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft     = 'draft';
    case Published = 'published';
    case Archived  = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft     => 'Borrador',
            self::Published => 'Publicado',
            self::Archived  => 'Archivado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft     => 'slate',
            self::Published => 'green',
            self::Archived  => 'amber',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
