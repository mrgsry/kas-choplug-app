<?php

namespace App\Enums;

enum ModuleAccess: string
{
    case None = 'none';
    case Read = 'read';
    case Write = 'write';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tanpa akses',
            self::Read => 'Hanya baca',
            self::Write => 'Baca & tulis',
        };
    }

    public function allowsRead(): bool
    {
        return $this !== self::None;
    }

    public function allowsWrite(): bool
    {
        return $this === self::Write;
    }
}
