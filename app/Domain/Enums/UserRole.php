<?php

namespace App\Domain\Enums;

enum UserRole: string
{
    case Employee = 'employee';
    case Admin = 'admin';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isEmployee(): bool
    {
        return $this === self::Employee;
    }
}
