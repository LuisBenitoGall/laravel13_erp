<?php

namespace App\Domains\Inventory\Enums;

enum StockOperation: string
{
    case Sum = 's';
    case Subtract = 'r';
}
