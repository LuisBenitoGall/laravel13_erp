<?php

namespace App\Domains\Admin\Services;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Support\NumberingPatternFormatter;
use App\Domains\Admin\ValueObjects\DocumentNumber;
use App\Support\Tenancy\CurrentCompany;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Numeración transaccional con bloqueo FOR UPDATE (R-BD-05).
 *
 * Resolución del patrón: `$patternId` explícito (Active, misma company y doc_type,
 * si no → excepción) → patrón por defecto Active del doc_type → sin patrón, stub
 * legacy `DOC-{n}` (contador con `pattern_id` null). La fila del patrón se bloquea
 * antes que la del contador para serializar también la primera emisión.
 */
class NumberingService
{
    public function __construct(
        private readonly CurrentCompany $currentCompany,
    ) {}

    /**
     * @param  array{date?: DateTimeInterface}  $context
     */
    public function next(NumberingDocType|string $docType, ?int $patternId = null, array $context = []): DocumentNumber
    {
        $companyId = $this->currentCompany->id();

        if ($companyId === null) {
            throw new RuntimeException('Cannot allocate document number without CurrentCompany.');
        }

        $docTypeValue = $docType instanceof NumberingDocType ? $docType->value : $docType;

        return DB::transaction(function () use ($companyId, $docTypeValue, $patternId, $context): DocumentNumber {
            $pattern = $this->lockPattern($companyId, $docTypeValue, $patternId);

            if ($pattern === null) {
                // Stub legacy: unique con pattern_id/period NULL no serializa en MySQL.
                // Ancla en companies FOR UPDATE antes del contador (primera emisión incluida).
                $this->lockCompanyAnchor($companyId);
                $sequence = $this->incrementCounter($companyId, $docTypeValue, null);

                return new DocumentNumber(
                    docType: $docTypeValue,
                    sequence: $sequence,
                    formatted: sprintf('%s-%d', strtoupper($docTypeValue), $sequence),
                );
            }

            $sequence = $this->incrementCounter($companyId, $docTypeValue, $pattern->id);

            return new DocumentNumber(
                docType: $docTypeValue,
                sequence: $sequence,
                formatted: NumberingPatternFormatter::format(
                    $pattern->segments,
                    $sequence,
                    $context['date'] ?? now(),
                ),
                patternId: $pattern->id,
            );
        });
    }

    /**
     * Serializa emisiones stub (sin NumberingPattern) por tenant.
     * No sustituye el unique; evita carrera en insert cuando pattern_id IS NULL.
     */
    private function lockCompanyAnchor(int $companyId): void
    {
        $locked = DB::table('companies')
            ->where('id', $companyId)
            ->lockForUpdate()
            ->first();

        if ($locked === null) {
            throw new RuntimeException(sprintf(
                'Cannot allocate stub document number: company [%d] not found for lock.',
                $companyId,
            ));
        }
    }

    private function lockPattern(int $companyId, string $docType, ?int $patternId): ?NumberingPattern
    {
        $query = NumberingPattern::query()
            ->withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('doc_type', $docType)
            ->where('status', NumberingPatternStatus::Active)
            ->lockForUpdate();

        if ($patternId !== null) {
            $pattern = $query->whereKey($patternId)->first();

            if ($pattern === null) {
                throw new RuntimeException(sprintf(
                    'Numbering pattern [%d] is not an active [%s] pattern of the current company.',
                    $patternId,
                    $docType,
                ));
            }

            return $pattern;
        }

        return $query->where('is_default', true)->orderBy('id')->first();
    }

    /** Contador por (company, doc_type, pattern, period); period null = sin reinicio. */
    private function incrementCounter(int $companyId, string $docType, ?int $patternId): int
    {
        $counter = DB::table('document_numbers')
            ->where('company_id', $companyId)
            ->where('doc_type', $docType)
            ->when(
                $patternId === null,
                fn ($query) => $query->whereNull('pattern_id'),
                fn ($query) => $query->where('pattern_id', $patternId),
            )
            ->whereNull('period')
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            DB::table('document_numbers')->insert([
                'company_id' => $companyId,
                'doc_type' => $docType,
                'pattern_id' => $patternId,
                'period' => null,
                'last_number' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return 1;
        }

        $sequence = (int) $counter->last_number + 1;

        DB::table('document_numbers')
            ->where('id', $counter->id)
            ->update([
                'last_number' => $sequence,
                'updated_at' => now(),
            ]);

        return $sequence;
    }
}
