import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import { Checkbox, Field, FormActions, FormHelpScope, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { capitalizeLabel } from '@/lib/capitalizeLabel';

export type ProductUnitOption = {
    id: number;
    name: string;
    symbol: string | null;
    status: string;
    is_default?: boolean;
};

type Props = {
    submitUrl: string;
    units: ProductUnitOption[];
    unitOptions: ProductUnitOption[];
    defaultUnitId: number | null;
    canUpdate?: boolean;
};

function labelFor(unit: ProductUnitOption): string {
    const name = capitalizeLabel(unit.name);
    if (unit.symbol) {
        return `${unit.symbol} — ${name}`;
    }

    return name;
}

export default function ProductUnitsPanel({
    submitUrl,
    units,
    unitOptions,
    defaultUnitId,
    canUpdate = true,
}: Props) {
    const { t } = useTranslation();

    const form = useForm<{
        unit_ids: number[];
        default_unit_id: string;
    }>({
        unit_ids: units.map((unit) => unit.id),
        default_unit_id: defaultUnitId ? String(defaultUnitId) : '',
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

    const defaultOptions = useMemo(
        () =>
            selectable
                .filter((unit) => form.data.unit_ids.includes(unit.id))
                .map((unit) => ({
                    value: String(unit.id),
                    label: labelFor(unit),
                })),
        [form.data.unit_ids, selectable],
    );

    function toggle(id: number, checked: boolean) {
        if (!canUpdate) {
            return;
        }

        const next = checked
            ? [...new Set([...form.data.unit_ids, id])]
            : form.data.unit_ids.filter((value) => value !== id);

        form.setData((data) => ({
            ...data,
            unit_ids: next,
            default_unit_id:
                data.default_unit_id && next.includes(Number(data.default_unit_id))
                    ? data.default_unit_id
                    : next.length === 1
                      ? String(next[0])
                      : '',
        }));
    }

    function onSubmit(event: FormEvent) {
        event.preventDefault();
        if (!canUpdate) {
            return;
        }

        form.transform((data) => ({
            unit_ids: data.unit_ids,
            default_unit_id: data.default_unit_id ? Number(data.default_unit_id) : null,
        }));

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

                <Field
                    label={t('unidad_por_defecto')}
                    htmlFor="product-default-unit"
                    fieldKey="default_unit_id"
                    error={form.errors.default_unit_id}
                    required={form.data.unit_ids.length > 0}
                >
                    <Select
                        id="product-default-unit"
                        options={defaultOptions}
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
                        <ul className="grid max-h-80 gap-2 overflow-y-auto sm:grid-cols-2">
                            {selectable.map((option) => {
                                const checked = form.data.unit_ids.includes(option.id);

                                return (
                                    <li key={option.id}>
                                        <Checkbox
                                            id={`product-unit-${option.id}`}
                                            label={
                                                option.status === 'active'
                                                    ? labelFor(option)
                                                    : `${labelFor(option)} (${t('inactivo')})`
                                            }
                                            checked={checked}
                                            disabled={!canUpdate}
                                            onCheckedChange={(value) => toggle(option.id, value)}
                                        />
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Field>

                {inactiveSelected.length > 0 ? (
                    <p className="text-sm text-amber-700">{t('unidad_inactiva_aviso')}</p>
                ) : null}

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
