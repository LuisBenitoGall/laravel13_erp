<?php

namespace App\Domains\Inventory\Enums;

enum StoreType: string
{
    case Regular = 'regular';
    case Incident = 'incident';
    case InternalConsumption = 'internal_consumption';
}
