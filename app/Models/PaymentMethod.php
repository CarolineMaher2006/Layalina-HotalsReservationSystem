<?php
declare(strict_types=1);
namespace App\Models;

enum PaymentMethod: string
{
    case Card = 'CARD';
    case Wallet = 'WALLET';
}
