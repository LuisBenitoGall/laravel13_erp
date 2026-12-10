import { router, useForm } from '@inertiajs/react';
import { Star, Trash2 } from 'lucide-react';
import { FormEvent, useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import { Field, FormActions, Select, type SelectOption } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { getJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import type { WorksiteProviderTariffRow } from '@/types/admin';

type Payload = {
    assigned_tariffs: WorksiteProviderTariffRow[];
    tariff_options: SelectOption[];
};

type Props = {
    /** `/admin/companies/worksites/{id}/tariffs` */
    baseUrl: string;
    canManage: boolean;
    /** Props iniciales opcionales (Edit Worksite); si faltan, GET al montar. */
    assignedTariffs?: WorksiteProviderTariffRow[];
    tariffOptions?: SelectOption[];
};

export default function WorksiteTariffsPanel({
    baseUrl,
    canManage,
    assignedTariffs: initialAssigned,
    tariffOptions: initialOptions,
}: Props) {
    const { t } = useTranslation();
    const form = useForm({ tariff_id: '' });
    const [assigned, setAssigned] = useState<WorksiteProviderTariffRow[]>(initialAssigned ?? []);
    const [options, setOptions] = useState<SelectOption[]>(initialOptions ?? []);
    const [pendingDelete, setPendingDelete] = useState<WorksiteProviderTariffRow | null>(null);

    const applyPayload = useCallback((payload: Payload) => {
        setAssigned(payload.assigned_tariffs);
        setOptions(payload.tariff_options);
    }, []);

    const refresh = useCallback(async () => {
        try {
            const payload = await getJson<Payload>(baseUrl);
            applyPayload(payload);
        } catch {
            toast.error(t('error_carga'));
        }
    }, [applyPayload, baseUrl, t]);

    useEffect(() => {
        if (initialAssigned !== undefined && initialOptions !== undefined) {
            setAssigned(initialAssigned);
            setOptions(initialOptions);

            return;
        }

        void refresh();
    }, [initialAssigned, initialOptions, refresh]);

    const onAssign = (event: FormEvent) => {
        event.preventDefault();
        if (!canManage || form.data.tariff_id === '') {
            return;
        }

        form.post(baseUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('tariff_id');
                void refresh();
            },
            onError: (errors) => {
                const message = Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        });
    };

    const setDefault = (row: WorksiteProviderTariffRow) => {
        if (!canManage || row.is_default) {
            return;
        }

        router.put(
            `${baseUrl}/${row.id}`,
            { is_default: true },
            {
                preserveScroll: true,
                onSuccess: () => {
                    void refresh();
                },
                onError: (errors) => {
                    const message = Object.values(errors)[0];
                    if (message) {
                        toast.error(String(message));
                    }
                },
            },
        );
    };

    const confirmDetach = () => {
        if (!canManage || pendingDelete === null) {
            return;
        }

        const id = pendingDelete.id;
        setPendingDelete(null);

        router.delete(`${baseUrl}/${id}`, {
            preserveScroll: true,
            onSuccess: () => {
                void refresh();
            },
            onError: (errors) => {
                const message = Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        });
    };

    return (
        <div className="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            {canManage && options.length > 0 ? (
                <form onSubmit={onAssign} className="space-y-3">
                    <Field
                        label={t('asignar_tarifa')}
                        htmlFor="worksite-tariff-id"
                        fieldKey="tariff_id"
                        error={form.errors.tariff_id}
                    >
                        <Select
                            id="worksite-tariff-id"
                            options={options}
                            value={form.data.tariff_id}
                            onChange={(value) => form.setData('tariff_id', value)}
                            placeholder={t('elegir')}
                        />
                    </Field>
                    <FormActions>
                        <Button type="submit" disabled={form.processing || form.data.tariff_id === ''}>
                            {t('asignar')}
                        </Button>
                    </FormActions>
                </form>
            ) : null}

            {assigned.length === 0 ? (
                <p className="text-sm text-slate-600">{t('sin_tarifas_asignadas')}</p>
            ) : (
                <ul className="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    {assigned.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div className="min-w-0">
                                <p className="font-medium text-slate-900">{row.tariff_name}</p>
                                <p className="text-sm text-slate-600">
                                    {row.discount_rate !== null && row.discount_rate !== undefined
                                        ? `${row.discount_rate} %`
                                        : '—'}
                                </p>
                            </div>
                            {canManage ? (
                                <div className="flex gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        disabled={row.is_default}
                                        title={t('marcar_por_defecto')}
                                        onClick={() => setDefault(row)}
                                    >
                                        <Star
                                            className={cn(
                                                'h-4 w-4',
                                                row.is_default && 'fill-amber-400 text-amber-500',
                                            )}
                                        />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        className="text-red-700 hover:text-red-800"
                                        title={t('quitar')}
                                        onClick={() => setPendingDelete(row)}
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingDelete(null);
                    }
                }}
                title={t('confirmar_quitar_tarifa')}
                confirmLabel={t('quitar')}
                onConfirm={confirmDetach}
            />
        </div>
    );
}
