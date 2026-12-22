import { router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    Input,
    InputGroup,
    NumberInput,
    Select,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import type { GeoOption, StoreRow, StoreStatus, StoreType } from '@/types/inventory';

type StoreFormData = {
    name: string;
    type: StoreType | '';
    address: string;
    cp: string;
    town_id: string;
    length_m: string;
    width_m: string;
    height_m: string;
    usable_volume: string;
    status: StoreStatus;
    usable_volume_choice: '' | 'recalculate' | 'keep';
};

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    countries: GeoOption[];
    initial?: Partial<StoreRow>;
};

async function fetchJson<T>(url: string): Promise<T> {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return response.json() as Promise<T>;
}

function measuresProduct(length: string, width: string, height: string): string {
    if (!length || !width || !height) {
        return '';
    }

    const product = Number(length) * Number(width) * Number(height);
    if (!Number.isFinite(product) || product <= 0) {
        return '';
    }

    return product.toFixed(3);
}

function measureChanged(from: string | null | undefined, to: string): boolean {
    const left = from ?? '';
    return left !== to && !(left !== '' && to !== '' && Number(left) === Number(to));
}

export default function StoreForm({ mode, submitUrl, method, countries, initial }: Props) {
    const { t } = useTranslation();
    const resolvedMethod = method ?? (mode === 'edit' ? 'put' : 'post');
    const typeLocked = mode === 'edit' && Boolean(initial?.featured);
    const usableManual = Boolean(initial?.usable_volume_manual);

    const [countryId, setCountryId] = useState(initial?.country_id ? String(initial.country_id) : '');
    const [provinceId, setProvinceId] = useState(
        initial?.province_id ? String(initial.province_id) : '',
    );
    const [provinces, setProvinces] = useState<GeoOption[]>([]);
    const [towns, setTowns] = useState<GeoOption[]>([]);
    const [choiceOpen, setChoiceOpen] = useState(false);

    const form = useForm<StoreFormData>({
        name: initial?.name ?? '',
        type: (initial?.type ?? '') as StoreType | '',
        address: initial?.address ?? '',
        cp: initial?.cp ?? '',
        town_id: initial?.town_id ? String(initial.town_id) : '',
        length_m: initial?.length_m ?? '',
        width_m: initial?.width_m ?? '',
        height_m: initial?.height_m ?? '',
        usable_volume: initial?.usable_volume ?? '',
        status: (initial?.status ?? 'active') as StoreStatus,
        usable_volume_choice: '',
    });

    const countryOptions = useMemo(
        () => countries.map((c) => ({ value: String(c.id), label: c.name })),
        [countries],
    );
    const provinceOptions = useMemo(
        () => provinces.map((p) => ({ value: String(p.id), label: p.name })),
        [provinces],
    );
    const townOptions = useMemo(
        () => towns.map((town) => ({ value: String(town.id), label: town.name })),
        [towns],
    );
    const typeOptions = useMemo(
        () => [
            { value: 'regular', label: t('tipo_almacen_regular') },
            { value: 'incident', label: t('tipo_almacen_incident') },
            { value: 'internal_consumption', label: t('tipo_almacen_internal_consumption') },
        ],
        [t],
    );
    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    useEffect(() => {
        if (!countryId) {
            setProvinces([]);
            return;
        }

        let cancelled = false;
        fetchJson<GeoOption[]>(`/admin/stocks/stores/geo/countries/${countryId}/provinces`)
            .then((rows) => {
                if (!cancelled) {
                    setProvinces(rows);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setProvinces([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [countryId]);

    useEffect(() => {
        if (!provinceId) {
            setTowns([]);
            return;
        }

        let cancelled = false;
        fetchJson<GeoOption[]>(`/admin/stocks/stores/geo/provinces/${provinceId}/towns`)
            .then((rows) => {
                if (!cancelled) {
                    setTowns(rows);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setTowns([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [provinceId]);

    const measuresChanged =
        mode === 'edit' &&
        (measureChanged(initial?.length_m, form.data.length_m) ||
            measureChanged(initial?.width_m, form.data.width_m) ||
            measureChanged(initial?.height_m, form.data.height_m));

    const submitWithChoice = (choice: '' | 'recalculate' | 'keep') => {
        const payload: Record<string, unknown> = {
            name: form.data.name,
            type: form.data.type,
            address: form.data.address || null,
            cp: form.data.cp || null,
            town_id: form.data.town_id ? Number(form.data.town_id) : null,
            length_m: form.data.length_m || null,
            width_m: form.data.width_m || null,
            height_m: form.data.height_m || null,
            usable_volume: form.data.usable_volume || null,
        };

        if (mode === 'edit') {
            payload.status = form.data.status;
            if (choice) {
                payload.usable_volume_choice = choice;
            }
            if (choice === 'recalculate') {
                payload.usable_volume =
                    measuresProduct(form.data.length_m, form.data.width_m, form.data.height_m) ||
                    null;
            }
        }

        form.transform(() => payload);
        const options = { preserveScroll: true };
        if (resolvedMethod === 'put') {
            form.put(submitUrl, options);
        } else {
            form.post(submitUrl);
        }
    };

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        if (mode === 'edit' && usableManual && measuresChanged && !form.data.usable_volume_choice) {
            setChoiceOpen(true);
            return;
        }

        submitWithChoice(form.data.usable_volume_choice);
    };

    const applyMeasure = (field: 'length_m' | 'width_m' | 'height_m', value: string) => {
        form.setData(field, value);
        if (!usableManual) {
            const next = {
                length_m: field === 'length_m' ? value : form.data.length_m,
                width_m: field === 'width_m' ? value : form.data.width_m,
                height_m: field === 'height_m' ? value : form.data.height_m,
            };
            form.setData('usable_volume', measuresProduct(next.length_m, next.width_m, next.height_m));
        } else {
            form.setData('usable_volume_choice', '');
        }
    };

    return (
        <FormHelpScope value="stores">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-mode={mode}
            >
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('nombre')}
                        htmlFor="store-name"
                        fieldKey="name"
                        error={form.errors.name}
                        required
                    >
                        <Input
                            id="store-name"
                            value={form.data.name}
                            maxLength={255}
                            onChange={(e) => form.setData('name', e.target.value)}
                        />
                    </Field>
                    <Field
                        label={t('tipo')}
                        htmlFor="store-type"
                        fieldKey="type"
                        error={form.errors.type}
                        required
                    >
                        <Select
                            id="store-type"
                            options={typeOptions}
                            value={form.data.type}
                            onChange={(value) => form.setData('type', value as StoreType)}
                            placeholder={t('elegir')}
                            disabled={typeLocked}
                        />
                    </Field>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <Field
                        className="md:col-span-3"
                        label={t('direccion')}
                        htmlFor="store-address"
                        fieldKey="address"
                        error={form.errors.address}
                    >
                        <Input
                            id="store-address"
                            value={form.data.address}
                            maxLength={255}
                            onChange={(e) => form.setData('address', e.target.value)}
                        />
                    </Field>
                    <Field
                        label={t('codigo_postal')}
                        htmlFor="store-cp"
                        fieldKey="cp"
                        error={form.errors.cp}
                    >
                        <Input
                            id="store-cp"
                            value={form.data.cp}
                            maxLength={16}
                            onChange={(e) => form.setData('cp', e.target.value)}
                        />
                    </Field>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Field label={t('pais')} htmlFor="store-country" fieldKey="country_id">
                        <Select
                            id="store-country"
                            options={countryOptions}
                            value={countryId}
                            onChange={(value) => {
                                setCountryId(value);
                                setProvinceId('');
                                form.setData('town_id', '');
                            }}
                            placeholder={t('elegir')}
                        />
                    </Field>
                    <Field label={t('provincia')} htmlFor="store-province" fieldKey="province_id">
                        <Select
                            id="store-province"
                            options={provinceOptions}
                            value={provinceId}
                            onChange={(value) => {
                                setProvinceId(value);
                                form.setData('town_id', '');
                            }}
                            placeholder={t('elegir')}
                            disabled={!countryId}
                        />
                    </Field>
                    <Field
                        label={t('poblacion')}
                        htmlFor="store-town"
                        fieldKey="town_id"
                        error={form.errors.town_id}
                    >
                        <Select
                            id="store-town"
                            options={townOptions}
                            value={form.data.town_id}
                            onChange={(value) => form.setData('town_id', value)}
                            placeholder={t('elegir')}
                            disabled={!provinceId}
                        />
                    </Field>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Field
                        label={t('largo')}
                        htmlFor="store-length"
                        fieldKey="length_m"
                        error={form.errors.length_m}
                    >
                        <InputGroup addon="m">
                            <NumberInput
                                id="store-length"
                                decimals={3}
                                value={form.data.length_m}
                                onChange={(value) => applyMeasure('length_m', value)}
                            />
                        </InputGroup>
                    </Field>
                    <Field
                        label={t('ancho')}
                        htmlFor="store-width"
                        fieldKey="width_m"
                        error={form.errors.width_m}
                    >
                        <InputGroup addon="m">
                            <NumberInput
                                id="store-width"
                                decimals={3}
                                value={form.data.width_m}
                                onChange={(value) => applyMeasure('width_m', value)}
                            />
                        </InputGroup>
                    </Field>
                    <Field
                        label={t('alto')}
                        htmlFor="store-height"
                        fieldKey="height_m"
                        error={form.errors.height_m}
                    >
                        <InputGroup addon="m">
                            <NumberInput
                                id="store-height"
                                decimals={3}
                                value={form.data.height_m}
                                onChange={(value) => applyMeasure('height_m', value)}
                            />
                        </InputGroup>
                    </Field>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('volumen_usable')}
                        htmlFor="store-usable"
                        fieldKey="usable_volume"
                        error={form.errors.usable_volume}
                    >
                        <InputGroup addon="m³">
                            <NumberInput
                                id="store-usable"
                                decimals={3}
                                value={form.data.usable_volume}
                                onChange={(value) => form.setData('usable_volume', value)}
                            />
                        </InputGroup>
                    </Field>
                    {mode === 'edit' ? (
                        <Field
                            label={t('estado')}
                            htmlFor="store-status"
                            fieldKey="status"
                            error={form.errors.status}
                        >
                            <Select
                                id="store-status"
                                options={statusOptions}
                                value={form.data.status}
                                onChange={(value) => form.setData('status', value as StoreStatus)}
                                placeholder={t('elegir')}
                            />
                        </Field>
                    ) : null}
                </div>

                {form.errors.usable_volume_choice ? (
                    <p className="text-sm text-red-700">{form.errors.usable_volume_choice}</p>
                ) : null}

                <FormActions>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => router.visit('/admin/stocks/stores')}
                    >
                        {t('cancelar')}
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>

            <Dialog open={choiceOpen} onOpenChange={setChoiceOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('usable_recalcular_titulo')}</DialogTitle>
                        <DialogDescription>{t('usable_recalcular_descripcion')}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => {
                                setChoiceOpen(false);
                                form.setData('usable_volume_choice', 'keep');
                                submitWithChoice('keep');
                            }}
                        >
                            {t('conservar')}
                        </Button>
                        <Button
                            type="button"
                            onClick={() => {
                                setChoiceOpen(false);
                                form.setData('usable_volume_choice', 'recalculate');
                                submitWithChoice('recalculate');
                            }}
                        >
                            {t('recalcular')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </FormHelpScope>
    );
}
