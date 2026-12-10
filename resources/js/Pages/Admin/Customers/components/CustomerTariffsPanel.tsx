import { router, useForm } from '@inertiajs/react';
import { FormEvent, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Field, FormActions, Select, type SelectOption } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import type { CustomerProviderTariffRow } from '@/types/admin';

type Props = {
    baseUrl: string;
    assignedTariffs: CustomerProviderTariffRow[];
    tariffOptions: SelectOption[];
    canManage: boolean;
};

export default function CustomerTariffsPanel({
    baseUrl,
    assignedTariffs,
    tariffOptions,
    canManage,
}: Props) {
    const { t } = useTranslation();
    const form = useForm({ tariff_id: '' });

    const options = useMemo(() => tariffOptions, [tariffOptions]);

    const onAssign = (event: FormEvent) => {
        event.preventDefault();
        if (!canManage || form.data.tariff_id === '') {
            return;
        }

        form.post(baseUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset('tariff_id'),
            onError: (errors) => {
                const message = Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        });
    };

    const setDefault = (assignmentId: number) => {
        if (!canManage) {
            return;
        }

        router.put(
            `${baseUrl}/${assignmentId}`,
            { is_default: true },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const message = Object.values(errors)[0];
                    if (message) {
                        toast.error(String(message));
                    }
                },
            },
        );
    };

    const detach = (assignmentId: number) => {
        if (!canManage) {
            return;
        }

        router.delete(`${baseUrl}/${assignmentId}`, {
            preserveScroll: true,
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
                        htmlFor="customer-tariff-id"
                        fieldKey="tariff_id"
                        error={form.errors.tariff_id}
                    >
                        <Select
                            id="customer-tariff-id"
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

            {assignedTariffs.length === 0 ? (
                <p className="text-sm text-slate-600">{t('sin_tarifas_asignadas')}</p>
            ) : (
                <ul className="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    {assignedTariffs.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div className="min-w-0">
                                <p className="font-medium text-slate-900">
                                    {row.tariff_name}
                                    {row.is_default ? (
                                        <span className="ml-2 text-xs font-normal text-amber-700">
                                            {t('por_defecto')}
                                        </span>
                                    ) : null}
                                </p>
                                <p className="text-sm text-slate-600">
                                    {row.discount_rate !== null && row.discount_rate !== undefined
                                        ? `${row.discount_rate} %`
                                        : '—'}
                                </p>
                            </div>
                            {canManage ? (
                                <div className="flex flex-wrap gap-2">
                                    {!row.is_default ? (
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            onClick={() => setDefault(row.id)}
                                        >
                                            {t('marcar_por_defecto')}
                                        </Button>
                                    ) : null}
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() => detach(row.id)}
                                    >
                                        {t('quitar')}
                                    </Button>
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
