<?php

namespace App\Domains\Admin\Http\Resources;

use App\Models\Phone;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila del tab Usuarios del vínculo comercial: `position` llega como alias del pivote
 * `user_companies` de la contraparte; `phones` = todos los del User (principal primero).
 *
 * @mixin User
 */
class CommercialLinkUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $position = $this->resource->getAttribute('position');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'surname' => $this->surname,
            'full_name' => trim($this->name.' '.($this->surname ?? '')),
            'position' => is_string($position) ? $position : null,
            'email' => $this->email,
            'phones' => $this->phones
                ->sortBy(fn (Phone $phone): string => sprintf(
                    '%d-%010d',
                    $phone->is_primary ? 0 : 1,
                    $phone->id,
                ))
                ->pluck('e164')
                ->implode(', '),
        ];
    }
}
