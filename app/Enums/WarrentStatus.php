<?php

namespace App\Enums;

enum WarrantyStatus: string
{
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case INACTIVE = 'inactive';

    public function getLabel(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::EXPIRED => 'Expired',
            self::INACTIVE => 'Inactive',
        };
    }
}