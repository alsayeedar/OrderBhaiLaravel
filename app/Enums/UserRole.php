<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';
    case Packer = 'packer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Manager => 'Manager',
            self::Staff => 'Staff',
            self::Packer => 'Packer',
        };
    }

    /**
     * Roles that an owner can assign to team members.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [
            self::Manager,
            self::Staff,
            self::Packer,
        ];
    }
}
