<?php
declare(strict_types=1);
namespace App\Models;

enum PaymentStatus: string
{
    case Successful = 'SUCCESSFUL';
    case Failed = 'FAILED';
}
