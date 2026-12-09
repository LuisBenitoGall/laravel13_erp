<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Enums\NumberingDocType;

/** «Patrones de proveedores»: NumberingPattern con doc_type=provider (Functionality `provider-patterns`). */
class ProviderPatternController extends CommercialPatternController
{
    public function docType(): NumberingDocType
    {
        return NumberingDocType::Provider;
    }

    protected function routePrefix(): string
    {
        return 'admin.provider-patterns';
    }

    protected function pagePrefix(): string
    {
        return 'Admin/ProviderPatterns';
    }
}
