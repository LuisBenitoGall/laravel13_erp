<?php

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Services\NumberingService;
use App\Support\Tenancy\CurrentCompany;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create();
    withCurrentCompany($this->company);
});

afterEach(function () {
    app(CurrentCompany::class)->set(null);
});

/*
|--------------------------------------------------------------------------
| Contención / locks
|--------------------------------------------------------------------------
| phpunit usa sqlite :memory: — no hay dos procesos ni FOR UPDATE entre
| conexiones reales. Evidencia: (1) primera emisión sin fila contador +
| segunda inmediata; (2) stub anclado a companies.lockForUpdate; (3) con
| patrón, lock de la fila NumberingPattern antes del contador. En MySQL
| eso serializa la carrera de insert bajo unique NULL.
*/

it('stub: primera emisión sin contador y segunda no colisionan', function () {
    $service = app(NumberingService::class);

    expect(DB::table('document_numbers')->where('doc_type', 'invoice')->whereNull('pattern_id')->exists())
        ->toBeFalse();

    $first = $service->next('invoice');
    $second = $service->next('invoice');

    expect($first->sequence)->toBe(1)
        ->and($second->sequence)->toBe(2)
        ->and($first->formatted)->toBe('INVOICE-1')
        ->and($second->formatted)->toBe('INVOICE-2')
        ->and($first->patternId)->toBeNull()
        ->and($first->formatted)->not->toBe($second->formatted);

    expect(DB::table('document_numbers')
        ->where('company_id', $this->company->id)
        ->where('doc_type', 'invoice')
        ->whereNull('pattern_id')
        ->value('last_number'))->toBe(2);
});

it('stub: dos emisiones del mismo doc_type en una TX reciben 1 y 2', function () {
    $service = app(NumberingService::class);

    $numbers = DB::transaction(function () use ($service) {
        return [
            $service->next('order')->sequence,
            $service->next('order')->sequence,
        ];
    });

    expect($numbers)->toBe([1, 2])
        ->and(DB::table('document_numbers')
            ->where('company_id', $this->company->id)
            ->where('doc_type', 'order')
            ->whereNull('pattern_id')
            ->value('last_number'))->toBe(2);
});

it('patrón: primera emisión sin fila contador y segunda no colisionan', function () {
    $pattern = NumberingPattern::factory()
        ->for($this->company)
        ->withSegments([
            ['type' => 'text', 'value' => 'ART-'],
            ['type' => 'digits', 'width' => 4],
        ])
        ->create();

    $service = app(NumberingService::class);

    expect(DB::table('document_numbers')->where('pattern_id', $pattern->id)->exists())->toBeFalse();

    $first = $service->next(NumberingDocType::Product, $pattern->id);
    $second = $service->next(NumberingDocType::Product, $pattern->id);

    expect($first->formatted)->toBe('ART-0001')
        ->and($first->patternId)->toBe($pattern->id)
        ->and($second->formatted)->toBe('ART-0002')
        ->and($first->sequence)->toBe(1)
        ->and($second->sequence)->toBe(2);

    expect(DB::table('document_numbers')->where('pattern_id', $pattern->id)->value('last_number'))->toBe(2);
});

it('patrón: dos emisiones en una TX con lock de patrón reciben secuencias distintas', function () {
    $pattern = NumberingPattern::factory()->for($this->company)->create();
    $service = app(NumberingService::class);

    // Ancla el invariante: la fila del patrón se bloquea antes del contador
    // (ver NumberingService::lockPattern). En sqlite no hay 2 procesos.
    $numbers = DB::transaction(function () use ($service, $pattern) {
        NumberingPattern::query()
            ->withoutGlobalScope('company')
            ->whereKey($pattern->id)
            ->lockForUpdate()
            ->first();

        return [
            $service->next(NumberingDocType::Product, $pattern->id)->formatted,
            $service->next(NumberingDocType::Product, $pattern->id)->formatted,
        ];
    });

    expect($numbers)->toBe(['ART-00001', 'ART-00002']);
});

it('formatea según los segmentos del patrón y no usa el stub DOC-n', function () {
    $pattern = NumberingPattern::factory()
        ->for($this->company)
        ->withSegments([
            ['type' => 'text', 'value' => 'ART-'],
            ['type' => 'digits', 'width' => 4],
        ])
        ->create();

    $service = app(NumberingService::class);

    $first = $service->next(NumberingDocType::Product, $pattern->id);
    $second = $service->next(NumberingDocType::Product, $pattern->id);

    expect($first->formatted)->toBe('ART-0001')
        ->and($first->patternId)->toBe($pattern->id)
        ->and($second->formatted)->toBe('ART-0002');
});

it('un patrón solo de dígitos emite valores tipo 00001', function () {
    $pattern = NumberingPattern::factory()
        ->for($this->company)
        ->withSegments([['type' => 'digits', 'width' => 5]])
        ->create();

    expect(app(NumberingService::class)->next(NumberingDocType::Product, $pattern->id)->formatted)
        ->toBe('00001');
});

it('el segmento year es literal del año de emisión y no reinicia la secuencia', function () {
    $pattern = NumberingPattern::factory()
        ->for($this->company)
        ->withSegments([
            ['type' => 'year'],
            ['type' => 'text', 'value' => '/'],
            ['type' => 'digits', 'width' => 3],
        ])
        ->create();

    $service = app(NumberingService::class);

    $first = $service->next(NumberingDocType::Product, $pattern->id, ['date' => CarbonImmutable::parse('2026-12-31')]);
    $second = $service->next(NumberingDocType::Product, $pattern->id, ['date' => CarbonImmutable::parse('2027-01-01')]);

    expect($first->formatted)->toBe('2026/001')
        ->and($second->formatted)->toBe('2027/002');
});

it('mantiene contadores independientes por patrón', function () {
    $patternA = NumberingPattern::factory()->for($this->company)
        ->withSegments([['type' => 'text', 'value' => 'A'], ['type' => 'digits', 'width' => 2]])
        ->create();
    $patternB = NumberingPattern::factory()->for($this->company)
        ->withSegments([['type' => 'text', 'value' => 'B'], ['type' => 'digits', 'width' => 2]])
        ->create();

    $service = app(NumberingService::class);

    $service->next(NumberingDocType::Product, $patternA->id);
    $service->next(NumberingDocType::Product, $patternA->id);

    expect($service->next(NumberingDocType::Product, $patternB->id)->formatted)->toBe('B01')
        ->and($service->next(NumberingDocType::Product, $patternA->id)->formatted)->toBe('A03');
});

it('sin patrón explícito usa el patrón por defecto Active del doc_type', function () {
    $default = NumberingPattern::factory()->for($this->company)->default()
        ->withSegments([['type' => 'text', 'value' => 'DEF-'], ['type' => 'digits', 'width' => 3]])
        ->create();

    $number = app(NumberingService::class)->next(NumberingDocType::Product);

    expect($number->formatted)->toBe('DEF-001')
        ->and($number->patternId)->toBe($default->id);
});

it('emite customer y provider con contadores independientes de product', function () {
    $segments = [['type' => 'text', 'value' => 'X'], ['type' => 'digits', 'width' => 3]];
    $product = NumberingPattern::factory()->for($this->company)->withSegments($segments)->create();
    $customer = NumberingPattern::factory()->for($this->company)
        ->ofDocType(NumberingDocType::Customer)->withSegments($segments)->create();
    $provider = NumberingPattern::factory()->for($this->company)
        ->ofDocType(NumberingDocType::Provider)->withSegments($segments)->create();

    $service = app(NumberingService::class);
    $service->next(NumberingDocType::Product, $product->id);
    $service->next(NumberingDocType::Product, $product->id);

    $customerNumber = $service->next(NumberingDocType::Customer, $customer->id);
    $providerNumber = $service->next(NumberingDocType::Provider, $provider->id);

    expect($customerNumber->formatted)->toBe('X001')
        ->and($customerNumber->docType)->toBe('customer')
        ->and($providerNumber->formatted)->toBe('X001')
        ->and($providerNumber->docType)->toBe('provider')
        ->and(NumberingDocType::Customer->functionalitySlug())->toBe('customer-patterns')
        ->and(NumberingDocType::Provider->functionalitySlug())->toBe('provider-patterns');
});

it('rechaza un patrón customer pedido como provider', function () {
    $customer = NumberingPattern::factory()->for($this->company)->ofDocType(NumberingDocType::Customer)->create();

    app(NumberingService::class)->next(NumberingDocType::Provider, $customer->id);
})->throws(RuntimeException::class);

it('rechaza patrones inactivos, de otra company o de otro doc_type', function (Closure $makePattern) {
    $pattern = $makePattern($this->company);

    app(NumberingService::class)->next(NumberingDocType::Product, $pattern->id);
})->with([
    'inactivo' => fn (Company $company) => NumberingPattern::factory()->for($company)->inactive()->create(),
    'otra company' => fn (Company $company) => NumberingPattern::factory()->create(),
    'otro doc_type' => fn (Company $company) => tap(
        NumberingPattern::factory()->for($company)->create(),
        fn (NumberingPattern $pattern) => DB::table('numbering_patterns')
            ->where('id', $pattern->id)
            ->update(['doc_type' => 'invoice']),
    ),
])->throws(RuntimeException::class);
