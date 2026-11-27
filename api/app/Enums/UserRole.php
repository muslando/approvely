<?php

namespace App\Enums;

enum UserRole: string
{
    case AccountManager = 'account_manager';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::AccountManager => 'Hesap yöneticisi',
            self::Client => 'Onay yetkilisi',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
