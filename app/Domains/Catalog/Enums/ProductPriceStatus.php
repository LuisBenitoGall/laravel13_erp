<?php

namespace App\Domains\Catalog\Enums;

enum ProductPriceStatus: string
{
    case Current = 'current';
    case Superseded = 'superseded';
}
