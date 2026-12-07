<?php

namespace App\Domains\Admin\Enums;

enum StartingSalePriceOrigin: string
{
    case AgreedWorksite = 'agreed_worksite';
    case AgreedCustomer = 'agreed_customer';
    case SheetDiscount = 'sheet_discount';
    case SheetMargin = 'sheet_margin';
    case Pvp = 'pvp';
    case MissingPvp = 'missing_pvp';
}
