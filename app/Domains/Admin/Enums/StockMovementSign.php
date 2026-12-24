<?php

namespace App\Domains\Admin\Enums;

enum StockMovementSign: string
{
    case Sum = 's';
    case Subtract = 'r';
    case Transfer = 'x';
    case InternalReturn = 'y';

    public function increasesBalance(): bool
    {
        return $this === self::Sum || $this === self::InternalReturn;
    }

    public function decreasesBalance(): bool
    {
        return $this === self::Subtract;
    }
}
