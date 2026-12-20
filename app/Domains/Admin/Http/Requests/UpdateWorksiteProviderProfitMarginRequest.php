<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\WorksiteTariffAuthorization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorksiteProviderProfitMarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        $worksite = WorksiteTariffAuthorization::findWorksite((int) $this->route('worksite'));

        return WorksiteTariffAuthorization::allowsManage($this->user(), $worksite);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_default' => ['required', 'accepted'],
        ];
    }
}
