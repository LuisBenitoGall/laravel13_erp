import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Checkbox, Field, FormActions, FormHelpScope, Input, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { capitalizeLabel } from '@/lib/capitalizeLabel';

export type ProductUnitOption = {
    id: number;
    name: string;
    symbol: string | null;
    status: string;
    is_default?: boolean;
    is_base?: boolean;
    factor_to_base?: string;
};

export type ResolvedSaleUnit = {
    id: number;
    name: string;
    symbol: string | null;
};

type Props = {
    submitUrl: string;
    units: ProductUnitOption[];
    unitOptions: ProductUnitOption[];
    defaultUnitId: number | null;
    baseUnitId: number | null;
    moq: string;
    saleIncrement: string;
    resolvedSaleUnit: ResolvedSaleUnit | null;
    globalDefaultUnit: ResolvedSaleUnit | null;
    canUpdate?: boolean;
};

function labelFor(unit: ProductUnitOption | ResolvedSaleUnit): string {
    const name = capitalizeLabel(unit.name);
    if (unit.symbol) {
        return `${unit.symbol} — ${name}`;
    }

    return name;
}

function initialFactors(units: ProductUnitOption[]): Record<string, string> {
    const factors: Record<string, string> = {};
    for (const unit of units) {
        if (!unit.is_base) {
            factors[String(unit.id)] = unit.factor_to_base ?? '';
        }
    }

    return factors;
}

function pickOrEmpty(current: string, next: number[]): string {
    if (current && next.includes(Number(current))) {
        return current;
    }

    return next.length === 1 ? String(next[0]) : '';
}

export default function ProductUnitsPanel({
    submitUrl,
    units,
    unitOptions,
    defaultUnitId,
    baseUnitId,
    moq,
    saleIncrement,
    resolvedSaleUnit,
    globalDefaultUnit,
    canUpdate = true,
}: Props) {
    const { t } = useTranslation();
    const [manageOpen, setManageOpen] = useState(false);
    const [draftIds, setDraftIds] = useState<number[]>([]);
    const [draftQuery, setDraftQuery] = useState('');

    const form = useForm<{
        unit_ids: number[];
        default_unit_id: string;
        base_unit_id: string;
        factors: Record<string, string>;
        moq: string;
        sale_increment: string;
    }>({
        unit_ids: units.map((unit) => unit.id),
        default_unit_id: defaultUnitId ? String(defaultUnitId) : '',
        base_unit_id: baseUnitId ? String(baseUnitId) : '',
        factors: initialFactors(units),
        moq,
        sale_increment: saleIncrement,
    });

    const selectable = useMemo(() => {
        const byId = new Map<number, ProductUnitOption>();
        for (const option of unitOptions) {
            byId.set(option.id, option);
        }
        for (const linked of units) {
            byId.set(linked.id, linked);
        }

        return Array.from(byId.values()).sort((a, b) =>
            a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }),
        );
    }, [units, unitOptions]);

    const inactiveSelected = useMemo(
        () =>
            selectable.filter(
                (unit) => form.data.unit_ids.includes(unit.id) && unit.status !== 'active',
            ),
        [form.data.unit_ids, selectable],
    );

    const adoptedOptions = useMemo(
        () =>
            selectable
                .filter((unit) => form.data.unit_ids.includes(unit.id))
                .map((unit) => ({
                    value: String(unit.id),
                    label: labelFor(unit),
                })),
        [form.data.unit_ids, selectable],
    );

    const adoptedUnits = useMemo(
        () => selectable.filter((unit) => form.data.unit_ids.includes(unit.id)),
        [form.data.unit_ids, selectable],
    );

    const filteredSelectable = useMemo(() => {
        const q = draftQuery.trim().toLocaleLowerCase();
        if (!q) {
            return selectable;
        }

        return selectable.filter((unit) => {
            const haystack = `${unit.name} ${unit.symbol ?? ''}`.toLocaleLowerCase();

            return haystack.includes(q);
        });
    }, [draftQuery, selectable]);

    const hasAdopted = form.data.unit_ids.length > 0;
    /** Empty draft: Unit global default (no preferida stale del servidor). */
    const emptyFallbackUnit = globalDefaultUnit;
    /** Hint cantidades: con draft vacío alinear al fallback global. */
    const quantitiesHintUnit = hasAdopted ? resolvedSaleUnit : globalDefaultUnit;

    function openManage() {
        if (!canUpdate) {
            return;
        }
        setDraftIds([...form.data.unit_ids]);
        setDraftQuery('');
        setManageOpen(true);
    }

    function toggleDraft(id: number, checked: boolean) {
        setDraftIds((prev) =>
            checked ? [...new Set([...prev, id])] : prev.filter((value) => value !== id),
        );
    }

    function applyDraft() {
        const next = [...new Set(draftIds)];
        const wasEmpty = form.data.unit_ids.length === 0;

        form.setData((data) => {
            const factors: Record<string, string> = {};

            if (next.length === 0) {
                return {
                    ...data,
                    unit_ids: [],
                    default_unit_id: '',
                    base_unit_id: '',
                    factors: {},
                };
            }

            let nextBase = pickOrEmpty(data.base_unit_id, next);
            let nextDefault = pickOrEmpty(data.default_unit_id, next);

            if (wasEmpty) {
                const first = String(next[0]);
                nextBase = first;
                nextDefault = first;
            }

            for (const id of next) {
                const key = String(id);
                if (key === nextBase) {
                    continue;
                }
                factors[key] = data.factors[key] ?? '';
            }

            return {
                ...data,
                unit_ids: next,
                default_unit_id: nextDefault,
                base_unit_id: nextBase,
                factors,
            };
        });

        setManageOpen(false);
    }

    function setBase(value: string) {
        form.setData((data) => {
            const factors = { ...data.factors };
            if (data.base_unit_id) {
                factors[data.base_unit_id] = factors[data.base_unit_id] ?? '';
            }
            if (value) {
                delete factors[value];
            }

            return {
                ...data,
                base_unit_id: value,
                factors,
            };
        });
    }

    function onSubmit(event: FormEvent) {
        event.preventDefault();
        if (!canUpdate) {
            return;
        }

        form.transform((data) => {
            const factors: Record<string, string> = {};
            for (const id of data.unit_ids) {
                if (String(id) === data.base_unit_id) {
                    continue;
                }
                factors[String(id)] = data.factors[String(id)] ?? '';
            }

            return {
                unit_ids: data.unit_ids,
                default_unit_id: data.default_unit_id ? Number(data.default_unit_id) : null,
                base_unit_id: data.base_unit_id ? Number(data.base_unit_id) : null,
                factors,
                moq: data.moq,
                sale_increment: data.sale_increment,
            };
        });

        form.put(submitUrl, {
            preserveScroll: true,
        });
    }

    return (
        <FormHelpScope value="products">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
            >
                <div>
                    <h2 className="text-sm font-semibold text-slate-900">{t('unidades')}</h2>
                    <p className="mt-1 text-sm text-slate-600">{t('unidades_producto_ayuda')}</p>
                </div>

                <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <section className="space-y-4" data-testid="product-units-master">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h3 className="text-sm font-medium text-slate-800">
                                {t('unidades_maestro_uom')}
                            </h3>
                            {canUpdate ? (
                                <Button
                                    type="button"
                                    variant="secondary"
                                    data-testid="product-units-manage-cta"
                                    onClick={openManage}
                                >
                                    {t('gestionar_unidades_producto')}
                                </Button>
                            ) : null}
                        </div>

                        {hasAdopted ? (
                            <ul
                                className="flex flex-wrap gap-2"
                                data-testid="product-units-adopted-chips"
                            >
                                {adoptedUnits.map((unit) => (
                                    <li
                                        key={unit.id}
                                        className="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700"
                                    >
                                        {labelFor(unit)}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div
                                className="rounded-lg border border-dashed border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"
                                data-testid="product-units-empty-state"
                            >
                                {emptyFallbackUnit
                                    ? t('unidades_producto_empty_fallback', {
                                          unit: labelFor(emptyFallbackUnit),
                                      })
                                    : t('unidades_producto_empty_sin_default')}
                            </div>
                        )}

                        <Field
                            label={t('unidad_base')}
                            htmlFor="product-base-unit"
                            fieldKey="base_unit_id"
                            error={form.errors.base_unit_id}
                            required={hasAdopted}
                        >
                            <Select
                                id="product-base-unit"
                                options={adoptedOptions}
                                value={form.data.base_unit_id || null}
                                disabled={!canUpdate || !hasAdopted}
                                placeholder={t('elegir')}
                                onChange={setBase}
                            />
                        </Field>

                        <Field
                            label={t('unidad_preferida_venta')}
                            htmlFor="product-default-unit"
                            fieldKey="default_unit_id"
                            error={form.errors.default_unit_id}
                            required={hasAdopted}
                        >
                            <Select
                                id="product-default-unit"
                                options={adoptedOptions}
                                value={form.data.default_unit_id || null}
                                disabled={!canUpdate || !hasAdopted}
                                placeholder={t('elegir')}
                                onChange={(value) => form.setData('default_unit_id', value)}
                            />
                        </Field>

                        {hasAdopted ? (
                            <Field
                                label={t('unidades_adoptadas')}
                                error={form.errors.unit_ids}
                                fieldKey="unit_ids"
                            >
                                <ul className="grid gap-3" data-testid="product-units-adopted-list">
                                    {adoptedUnits.map((option) => {
                                        const isBase =
                                            String(option.id) === form.data.base_unit_id;
                                        const factorError =
                                            form.errors[`factors.${option.id}`] ??
                                            form.errors[`factors.${String(option.id)}`];

                                        return (
                                            <li
                                                key={option.id}
                                                className="space-y-2 rounded-lg border border-slate-100 p-3"
                                            >
                                                <p className="text-sm font-medium text-slate-800">
                                                    {option.status === 'active'
                                                        ? labelFor(option)
                                                        : `${labelFor(option)} (${t('inactivo')})`}
                                                </p>
                                                {!isBase ? (
                                                    <Field
                                                        label={t('unidad_coef_a_base')}
                                                        htmlFor={`product-unit-factor-${option.id}`}
                                                        fieldKey={`factors.${option.id}`}
                                                        error={factorError}
                                                        required
                                                    >
                                                        <Input
                                                            id={`product-unit-factor-${option.id}`}
                                                            type="number"
                                                            inputMode="decimal"
                                                            step="any"
                                                            min="0.000001"
                                                            value={
                                                                form.data.factors[
                                                                    String(option.id)
                                                                ] ?? ''
                                                            }
                                                            disabled={!canUpdate}
                                                            placeholder={t(
                                                                'unidad_coef_placeholder',
                                                            )}
                                                            onChange={(e) =>
                                                                form.setData('factors', {
                                                                    ...form.data.factors,
                                                                    [String(option.id)]:
                                                                        e.target.value,
                                                                })
                                                            }
                                                        />
                                                    </Field>
                                                ) : (
                                                    <p className="text-xs text-slate-500">
                                                        {t('unidad_base_factor_uno')}
                                                    </p>
                                                )}
                                            </li>
                                        );
                                    })}
                                </ul>
                            </Field>
                        ) : form.errors.unit_ids ? (
                            <p className="text-sm text-red-600">{form.errors.unit_ids}</p>
                        ) : null}

                        {hasAdopted && form.data.base_unit_id ? (
                            <p className="text-xs text-slate-500">{t('unidad_base_cambio_aviso')}</p>
                        ) : null}

                        {inactiveSelected.length > 0 ? (
                            <p className="text-sm text-amber-700">{t('unidad_inactiva_aviso')}</p>
                        ) : null}
                    </section>

                    <section className="space-y-4" data-testid="product-units-quantities">
                        <h3 className="text-sm font-medium text-slate-800">
                            {t('unidades_cantidades')}
                        </h3>

                        {quantitiesHintUnit ? (
                            <p className="text-sm text-slate-600">
                                {t('unidad_venta_resuelta_hint', {
                                    unit: labelFor(quantitiesHintUnit),
                                })}
                            </p>
                        ) : (
                            <p className="text-sm text-amber-700">
                                {t('unidad_venta_resuelta_faltante')}
                            </p>
                        )}

                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('producto_moq')}
                                htmlFor="product-moq"
                                fieldKey="moq"
                                error={form.errors.moq}
                                required
                            >
                                <Input
                                    id="product-moq"
                                    type="number"
                                    inputMode="decimal"
                                    step="0.01"
                                    min="0.01"
                                    value={form.data.moq}
                                    disabled={!canUpdate}
                                    onChange={(e) => form.setData('moq', e.target.value)}
                                />
                            </Field>

                            <Field
                                label={t('producto_sale_increment')}
                                htmlFor="product-sale-increment"
                                fieldKey="sale_increment"
                                error={form.errors.sale_increment}
                                required
                            >
                                <Input
                                    id="product-sale-increment"
                                    type="number"
                                    inputMode="decimal"
                                    step="0.01"
                                    min="0.01"
                                    value={form.data.sale_increment}
                                    disabled={!canUpdate}
                                    onChange={(e) =>
                                        form.setData('sale_increment', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                    </section>
                </div>

                {canUpdate ? (
                    <FormActions>
                        <Button type="submit" disabled={form.processing}>
                            {t('guardar')}
                        </Button>
                    </FormActions>
                ) : null}
            </form>

            <Dialog open={manageOpen} onOpenChange={setManageOpen}>
                <DialogContent
                    className="max-w-lg"
                    data-testid="product-units-manage-dialog"
                >
                    <DialogHeader>
                        <DialogTitle>{t('unidades_producto_modal_titulo')}</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <p className="text-sm text-slate-600">
                            {t('unidades_producto_modal_ayuda')}
                        </p>
                        <Field
                            label={t('buscar')}
                            htmlFor="product-units-manage-search"
                            fieldKey="unit_search"
                        >
                            <Input
                                id="product-units-manage-search"
                                type="search"
                                value={draftQuery}
                                placeholder={t('buscar')}
                                onChange={(e) => setDraftQuery(e.target.value)}
                                autoFocus
                            />
                        </Field>

                        {selectable.length === 0 ? (
                            <p className="text-sm text-slate-500">{t('unidades_sin_opciones')}</p>
                        ) : filteredSelectable.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                {t('unidades_producto_modal_sin_resultados')}
                            </p>
                        ) : (
                            <ul className="grid max-h-96 gap-2 overflow-y-auto rounded-md border border-slate-200 p-3">
                                {filteredSelectable.map((option) => {
                                    const checked = draftIds.includes(option.id);

                                    return (
                                        <li key={option.id}>
                                            <Checkbox
                                                id={`product-unit-draft-${option.id}`}
                                                label={
                                                    option.status === 'active'
                                                        ? labelFor(option)
                                                        : `${labelFor(option)} (${t('inactivo')})`
                                                }
                                                checked={checked}
                                                onCheckedChange={(value) =>
                                                    toggleDraft(option.id, value)
                                                }
                                            />
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </div>

                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setManageOpen(false)}
                        >
                            {t('cancelar')}
                        </Button>
                        <Button
                            type="button"
                            data-testid="product-units-manage-apply"
                            onClick={applyDraft}
                        >
                            {t('aplicar')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </FormHelpScope>
    );
}
