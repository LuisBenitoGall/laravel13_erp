import { useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormHelpScope, Input, Select, Switch } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { getJson } from '@/lib/http';
import type { WorksiteLocationRow } from '@/types/admin';

type GeoOption = { id: number; name: string };

/** Opciones hijas ligadas al id padre que las cargó (evita mostrar las de otro padre). */
type GeoChildren = { parentId: string; rows: GeoOption[] };

type LocationFormData = {
    address: string;
    cp: string;
    town_id: string;
    featured: boolean;
    status: WorksiteLocationRow['status'];
};

type Props = {
    worksiteId: number;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** null = alta; fila = edición (mismo modal). */
    location: WorksiteLocationRow | null;
    /** Alta: Principal ON si el CC aún no tiene direcciones. */
    defaultFeatured: boolean;
    onSaved: () => void;
};

/** Cascada país → provincia → población compartida con Workplace (`workplaces/geo/*`). */
const GEO_BASE = '/admin/companies/workplaces/geo';

function toOptions(rows: GeoOption[]) {
    return rows.map((row) => ({ value: String(row.id), label: row.name }));
}

export default function WorksiteLocationDialog({
    worksiteId,
    open,
    onOpenChange,
    location,
    defaultFeatured,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const isEdit = location !== null;
    const [countries, setCountries] = useState<GeoOption[]>([]);
    const [provinces, setProvinces] = useState<GeoChildren>({ parentId: '', rows: [] });
    const [towns, setTowns] = useState<GeoChildren>({ parentId: '', rows: [] });
    const [countryId, setCountryId] = useState(
        location?.country_id ? String(location.country_id) : '',
    );
    const [provinceId, setProvinceId] = useState(
        location?.province_id ? String(location.province_id) : '',
    );

    const form = useForm<LocationFormData>({
        address: location?.address ?? '',
        cp: location?.cp ?? '',
        town_id: location?.town_id ? String(location.town_id) : '',
        featured: location?.featured ?? defaultFeatured,
        status: location?.status ?? 'active',
    });

    useEffect(() => {
        let cancelled = false;
        getJson<GeoOption[]>(`${GEO_BASE}/countries`)
            .then((rows) => {
                if (!cancelled) {
                    setCountries(rows);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setCountries([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    useEffect(() => {
        if (!countryId) {
            return;
        }

        let cancelled = false;
        getJson<GeoOption[]>(`${GEO_BASE}/countries/${countryId}/provinces`)
            .then((rows) => {
                if (!cancelled) {
                    setProvinces({ parentId: countryId, rows });
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setProvinces({ parentId: countryId, rows: [] });
                }
            });

        return () => {
            cancelled = true;
        };
    }, [countryId]);

    useEffect(() => {
        if (!provinceId) {
            return;
        }

        let cancelled = false;
        getJson<GeoOption[]>(`${GEO_BASE}/provinces/${provinceId}/towns`)
            .then((rows) => {
                if (!cancelled) {
                    setTowns({ parentId: provinceId, rows });
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setTowns({ parentId: provinceId, rows: [] });
                }
            });

        return () => {
            cancelled = true;
        };
    }, [provinceId]);

    const countryOptions = useMemo(() => toOptions(countries), [countries]);
    const provinceOptions = useMemo(
        () => (countryId && provinces.parentId === countryId ? toOptions(provinces.rows) : []),
        [countryId, provinces],
    );
    const townOptions = useMemo(
        () => (provinceId && towns.parentId === provinceId ? toOptions(towns.rows) : []),
        [provinceId, towns],
    );

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            address: data.address,
            cp: data.cp || null,
            town_id: data.town_id ? Number(data.town_id) : null,
            featured: data.featured,
            status: data.status,
        }));

        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                onOpenChange(false);
                onSaved();
            },
        };

        if (isEdit) {
            form.put(`/admin/companies/worksites/${worksiteId}/locations/${location.id}`, options);
        } else {
            form.post(`/admin/companies/worksites/${worksiteId}/locations`, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t(isEdit ? 'editar_direccion' : 'anadir_direccion')}</DialogTitle>
                </DialogHeader>
                <FormHelpScope value="worksite_locations">
                    <form
                        onSubmit={onSubmit}
                        className="space-y-4"
                        data-mode={isEdit ? 'edit' : 'create'}
                    >
                        <Field
                            label={t('direccion')}
                            htmlFor="worksite-location-address"
                            fieldKey="address"
                            error={form.errors.address}
                            required
                        >
                            <Input
                                id="worksite-location-address"
                                value={form.data.address}
                                disabled={form.processing}
                                onChange={(e) => form.setData('address', e.target.value)}
                            />
                        </Field>

                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('codigo_postal')}
                                htmlFor="worksite-location-cp"
                                fieldKey="cp"
                                error={form.errors.cp}
                            >
                                <Input
                                    id="worksite-location-cp"
                                    value={form.data.cp}
                                    maxLength={16}
                                    disabled={form.processing}
                                    onChange={(e) => form.setData('cp', e.target.value)}
                                />
                            </Field>
                            <Field
                                label={t('pais')}
                                htmlFor="worksite-location-country"
                                fieldKey="country_id"
                            >
                                <Select
                                    id="worksite-location-country"
                                    options={countryOptions}
                                    value={countryId}
                                    onChange={(value) => {
                                        setCountryId(value);
                                        setProvinceId('');
                                        form.setData('town_id', '');
                                    }}
                                    placeholder={t('elegir')}
                                    disabled={form.processing}
                                />
                            </Field>
                        </div>

                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('provincia')}
                                htmlFor="worksite-location-province"
                                fieldKey="province_id"
                            >
                                <Select
                                    id="worksite-location-province"
                                    options={provinceOptions}
                                    value={provinceId}
                                    onChange={(value) => {
                                        setProvinceId(value);
                                        form.setData('town_id', '');
                                    }}
                                    placeholder={t('elegir')}
                                    disabled={!countryId || form.processing}
                                />
                            </Field>
                            <Field
                                label={t('poblacion')}
                                htmlFor="worksite-location-town"
                                fieldKey="town_id"
                                error={form.errors.town_id}
                            >
                                <Select
                                    id="worksite-location-town"
                                    options={townOptions}
                                    value={form.data.town_id}
                                    onChange={(value) => form.setData('town_id', value)}
                                    placeholder={t('elegir')}
                                    disabled={!provinceId || form.processing}
                                />
                            </Field>
                        </div>

                        <div className="flex flex-row flex-wrap items-start gap-x-8 gap-y-3">
                            <Field
                                label={t('activo')}
                                htmlFor="worksite-location-status"
                                fieldKey="status"
                                error={form.errors.status}
                                tipAlign="center"
                                className="w-auto"
                            >
                                <Switch
                                    id="worksite-location-status"
                                    className="mt-1.5"
                                    checked={form.data.status === 'active'}
                                    disabled={form.processing}
                                    onCheckedChange={(checked) =>
                                        form.setData('status', checked ? 'active' : 'inactive')
                                    }
                                />
                            </Field>
                            <Field
                                label={t('principal')}
                                htmlFor="worksite-location-featured"
                                fieldKey="featured"
                                error={form.errors.featured}
                                tipAlign="center"
                                className="w-auto"
                            >
                                <Switch
                                    id="worksite-location-featured"
                                    className="mt-1.5"
                                    checked={form.data.featured}
                                    disabled={form.processing}
                                    onCheckedChange={(checked) => form.setData('featured', checked)}
                                />
                            </Field>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => onOpenChange(false)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
