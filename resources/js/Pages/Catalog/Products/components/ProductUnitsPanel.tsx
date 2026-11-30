import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import { Checkbox, Field, FormActions, FormHelpScope, Input, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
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

export default function ProductUnitsPanel({
    submitUrl,
    units,
    unitOptions,
    defaultUnitId,
    baseUnitId,
    moq,
    saleIncrement,
    resolvedSaleUnit,
    canUpdate = true,
}: Props) {
    const { t } = useTranslation();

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

    function toggle(id: number, checked: boolean) {
        if (!canUpdate) {
            return;
        }

        const next = checked
            ? [...new Set([...form.data.unit_ids, id])]
            : form.data.unit_ids.filter((value) => value !== id);

        form.setData((data) => {
            const factors = { ...data.factors };
            if (checked) {
                if (!factors[String(id)] && String(id) !== data.base_unit_id) {
                    factors[String(id)] = '';
                }
            } else {
                delete factors[String(id)];
            }

            const pickOrEmpty = (current: string): string => {
                if (current && next.includes(Number(current))) {
                    return current;
                }

                return next.length === 1 ? String(next[0]) : '';
            };

            const nextBase = pickOrEmpty(data.base_unit_id);
            if (nextBase) {
                delete factors[nextBase];
            }

            return {
                ...data,
                unit_ids: next,
                default_unit_id: pickOrEmpty(data.default_unit_id),
                base_unit_id: nextBase,
                factors,
            };
        });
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
                        <h3 className="text-sm font-medium text-slate-800">
                            {t('unidades_maestro_uom')}
                        </h3>

                        <Field
                            label={t('unidad_base')}
                            htmlFor="product-base-unit"
                            fieldKey="base_unit_id"
                            error={form.errors.base_unit_id}
                            required={form.data.unit_ids.length > 0}
                        >
                            <Select
                                id="product-base-unit"
                                options={adoptedOptions}
                                value={form.data.base_unit_id || null}
                                disabled={!canUpdate || form.data.unit_ids.length === 0}
                                placeholder={t('elegir')}
                                onChange={setBase}
                            />
                        </Field>

                        <Field
                            label={t('unidad_preferida_venta')}
                            htmlFor="product-default-unit"
                            fieldKey="default_unit_id"
                            error={form.errors.default_unit_id}
                            required={form.data.unit_ids.length > 0}
                        >
                            <Select
                                id="product-default-unit"
                                options={adoptedOptions}
                                value={form.data.default_unit_id || null}
                                disabled={!canUpdate || form.data.unit_ids.length === 0}
                                placeholder={t('elegir')}
                                onChange={(value) => form.setData('default_unit_id', value)}
                            />
                        </Field>

                        <Field
                            label={t('unidades_adoptadas')}
                            error={form.errors.unit_ids}
                            fieldKey="unit_ids"
                        >
                            {selectable.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('unidades_sin_opciones')}</p>
                            ) : (
                                <ul className="grid max-h-80 gap-3 overflow-y-auto">
                                    {selectable.map((option) => {
                                        const checked = form.data.unit_ids.includes(option.id);
                                        const isBase =
                                            checked && String(option.id) === form.data.base_unit_id;
                                        const factorError =
                                            form.errors[`factors.${option.id}`] ??
                                            form.errors[`factors.${String(option.id)}`];

                                        return (
                                            <li
                                                key={option.id}
                                                className="space-y-2 rounded-lg border border-slate-100 p-3"
                                            >
                                                <Checkbox
                                                    id={`product-unit-${option.id}`}
                                                    label={
                                                        option.status === 'active'
                                                            ? labelFor(option)
                                                            : `${labelFor(option)} (${t('inactivo')})`
                                                    }
                                                    checked={checked}
                                                    disabled={!canUpdate}
                                                    onCheckedChange={(value) =>
                                                        toggle(option.id, value)
                                                    }
                                                />
                                                {checked && !isBase ? (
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
                                                ) : null}
                                                {isBase ? (
                                                    <p className="text-xs text-slate-500">
                                                        {t('unidad_base_factor_uno')}
                                                    </p>
                                                ) : null}
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </Field>

                        {adoptedUnits.length > 0 && form.data.base_unit_id ? (
                            <p className="text-xs text-slate-500">{t('unidad_base_cambio_aviso')}</p>
                        ) : null}

                        {inactiveSelected.length > 0 ? (
                            <p className="text-sm text-amber-700">{t('unidad_inactiva_aviso')}</p>
                        ) : null}
                    </section>

                    <section
                        className="space-y-4"
                        data-testid="product-units-quantities"
                    >
                        <h3 className="text-sm font-medium text-slate-800">
                            {t('unidades_cantidades')}
                        </h3>

                        {resolvedSaleUnit ? (
                            <p className="text-sm text-slate-600">
                                {t('unidad_venta_resuelta_hint', {
                                    unit: labelFor(resolvedSaleUnit),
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
        </FormHelpScope>
    );
}
