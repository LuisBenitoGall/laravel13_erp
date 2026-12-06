<?php

namespace App\Domains\Admin\Enums;

enum CustomerPricingMode: string
{
    case None = 'none';
    case Discount = 'discount';
    case Margin = 'margin';
}
