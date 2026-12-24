<?php

namespace App\Domains\Admin\Enums;

enum StockMovementStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
