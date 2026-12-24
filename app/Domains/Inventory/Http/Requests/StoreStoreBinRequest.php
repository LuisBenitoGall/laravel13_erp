<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Foundation\Http\FormRequest;

class StoreStoreBinRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var StoreZone $zone */
        $zone = $this->route('zone');

        return $this->user()?->can('create', [StoreBin::class, $zone]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $segments = $this->input('segments', []);

        if (! is_array($segments)) {
            return;
        }

        $normalized = [];

        foreach ($segments as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $normalized[$key] = StoreMapTemplate::normalizeCode($value);
            }
        }

        $this->merge(['segments' => $normalized]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var StoreZone $zone */
        $zone = $this->route('zone');
        $template = StoreMapTemplate::assertValid($zone->template);

        $rules = [
            'segments' => ['required', 'array'],
            'code' => ['prohibited'],
        ];

        foreach ($template['segments'] as $segment) {
            $rules['segments.'.$segment] = ['required', 'string', 'max:16', 'regex:'.StoreMapTemplate::SEGMENT_PATTERN];
        }

        return $rules;
    }

    /**
     * @return array{segments: array<string, string>}
     */
    public function binPayload(): array
    {
        /** @var array{segments: array<string, string>} $validated */
        $validated = $this->validated();

        return [
            'segments' => $validated['segments'],
        ];
    }
}
