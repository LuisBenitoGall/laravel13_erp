<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<NumberingPattern> */
class NumberingPatternFactory extends Factory
{
    protected $model = NumberingPattern::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'company_id' => Company::factory(),
            'doc_type' => NumberingDocType::Product,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'segments' => [
                ['type' => 'text', 'value' => 'ART-'],
                ['type' => 'digits', 'width' => 5],
            ],
            'yearly_reset' => false,
            'is_default' => false,
            'status' => NumberingPatternStatus::Active,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => NumberingPatternStatus::Active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => NumberingPatternStatus::Inactive,
        ]);
    }

    public function ofDocType(NumberingDocType $docType): static
    {
        return $this->state(fn (): array => [
            'doc_type' => $docType,
        ]);
    }

    public function default(): static
    {
        return $this->state(fn (): array => [
            'is_default' => true,
        ]);
    }

    /**
     * @param  list<array{type: string, value?: string, width?: int}>  $segments
     */
    public function withSegments(array $segments): static
    {
        return $this->state(fn (): array => [
            'segments' => $segments,
        ]);
    }
}
