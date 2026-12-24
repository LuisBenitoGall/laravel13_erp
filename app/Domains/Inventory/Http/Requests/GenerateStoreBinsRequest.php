<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Foundation\Http\FormRequest;

class GenerateStoreBinsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StoreZone $zone */
        $zone = $this->route('zone');

        return $this->user()?->can('create', [StoreBin::class, $zone]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $ranges = $this->input('ranges', []);

        if (! is_array($ranges)) {
            return;
        }

        $normalized = [];

        foreach ($ranges as $key => $range) {
            if (! is_string($key) || ! is_array($range)) {
                continue;
            }

            $normalized[$key] = [
                'from' => is_string($range['from'] ?? null)
                    ? StoreMapTemplate::normalizeCode($range['from'])
                    : ($range['from'] ?? null),
                'to' => is_string($range['to'] ?? null)
                    ? StoreMapTemplate::normalizeCode($range['to'])
                    : ($range['to'] ?? null),
            ];
        }

        $this->merge(['ranges' => $normalized]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var StoreZone $zone */
        $zone = $this->route('zone');
        $template = StoreMapTemplate::assertValid($zone->template);

        $rules = [
            'ranges' => ['required', 'array'],
            'code' => ['prohibited'],
            'segments' => ['prohibited'],
        ];

        foreach ($template['segments'] as $segment) {
            $rules['ranges.'.$segment] = ['required', 'array'];
            $rules['ranges.'.$segment.'.from'] = ['required', 'string', 'max:16'];
            $rules['ranges.'.$segment.'.to'] = ['required', 'string', 'max:16'];
        }

        return $rules;
    }

    /**
     * @return array{ranges: array<string, array{from: string, to: string}>}
     */
    public function generatePayload(): array
    {
        /** @var array{ranges: array<string, array{from: string, to: string}>} $validated */
        $validated = $this->validated();

        return [
            'ranges' => $validated['ranges'],
        ];
    }
}
