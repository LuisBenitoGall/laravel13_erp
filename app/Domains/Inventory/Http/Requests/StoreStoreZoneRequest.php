<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStoreZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Store $store */
        $store = $this->route('store');

        return $this->user()?->can('create', [StoreZone::class, $store]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => StoreMapTemplate::normalizeCode($code)]);
        }

        $this->merge([
            'segments' => $this->canonicalSegments(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:255'],
            'segments' => ['required', 'array', 'min:1', 'max:4'],
            'segments.*' => ['required', 'string', Rule::in(StoreMapTemplate::CANONICAL_SEGMENTS)],
            'template' => ['prohibited'],
        ];
    }

    /**
     * @return array{code: string, name: string, template: array{separator: string, segments: list<string>}}
     */
    public function zonePayload(): array
    {
        /** @var array{code: string, name: string, segments: list<string>} $validated */
        $validated = $this->validated();

        return [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'template' => [
                'separator' => StoreMapTemplate::SEPARATOR,
                'segments' => $validated['segments'],
            ],
        ];
    }

    /** @return list<string> */
    private function canonicalSegments(): array
    {
        $raw = $this->input('segments', []);

        if (! is_array($raw)) {
            return [];
        }

        $selected = [];

        foreach ($raw as $segment) {
            if (is_string($segment)) {
                $selected[] = $segment;
            }
        }

        return array_values(array_filter(
            StoreMapTemplate::CANONICAL_SEGMENTS,
            fn (string $segment): bool => in_array($segment, $selected, true),
        ));
    }
}
