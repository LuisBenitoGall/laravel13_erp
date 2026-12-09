<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Support\Facades\DB;

/** Soft delete del vínculo comercial (cliente o proveedor según quién lo gestione). */
class DeleteCustomerProvider
{
    public function handle(CustomerProvider $customerProvider): void
    {
        DB::transaction(function () use ($customerProvider): void {
            $customerProvider->delete();
        });
    }
}
