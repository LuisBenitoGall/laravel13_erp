<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Enums\NumberingDocType;

/** «Patrones de clientes»: NumberingPattern con doc_type=customer (Functionality `customer-patterns`). */
class CustomerPatternController extends CommercialPatternController
{
    public function docType(): NumberingDocType
    {
        return NumberingDocType::Customer;
    }

    protected function routePrefix(): string
    {
        return 'admin.customer-patterns';
    }

    protected function pagePrefix(): string
    {
        return 'Admin/CustomerPatterns';
    }
}
