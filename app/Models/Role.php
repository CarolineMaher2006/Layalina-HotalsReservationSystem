<?php
declare(strict_types=1);
namespace App\Models;

enum Role: string
{
    case Customer = 'CUSTOMER';
    case HotelAdmin = 'HOTEL_ADMIN';
    case SystemAdmin = 'SYSTEM_ADMIN';

    public function home(): string
    {
        return match ($this) {
            self::Customer => '/account',
            self::HotelAdmin => '/hotel-admin',
            self::SystemAdmin => '/admin',
        };
    }
}
