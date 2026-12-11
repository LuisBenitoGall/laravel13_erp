import { router, useForm } from '@inertiajs/react';
import { Star, Trash2 } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import { Field, FormActions, Select, type SelectOption } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { cn } from '@/lib/utils';
import type { CustomerProviderProfitMarginRow } from '@/types/admin';

type Props = {
    baseUrl: string;
    assignedProfitMargins: CustomerProviderProfitMarginRow[];
    profitMarginOptions: SelectOption[];
    canManage: boolean;
};

export default function CustomerProfitMarginsPanel({
    baseUrl,
    assignedProfitMargins,
    profitMarginOptions,
    canManage,
}: Props) {
    const { t } = useTranslation();
    const form = useForm({ profit_margin_id: '' });
    const [pendingDelete, setPendingDelete] = useState<CustomerProviderProfitMarginRow | null>(
        null,
    );

    const options = useMemo(() => profitMarginOptions, [profitMarginOptions]);

    const onAssign = (event: FormEvent) => {
        event.preventDefault();
        if (!canManage || form.data.profit_margin_id === '') {
            return;
        }

        form.post(baseUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset('profit_margin_id'),
            onError: (errors) => {
                const message = Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        });
    };

    const setDefault = (row: CustomerProviderProfitMarginRow) => {
        if (!canManage || row.is_default) {
            return;
        }

        router.put(
            `${baseUrl}/${row.id}`,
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

    const confirmDetach = () => {
        if (!canManage || pendingDelete === null) {
            return;
        }

        const id = pendingDelete.id;
        setPendingDelete(null);

        router.delete(`${baseUrl}/${id}`, {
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
                        label={t('asignar_margen_beneficio')}
                        htmlFor="customer-profit-margin-id"
                        fieldKey="profit_margin_id"
                        error={form.errors.profit_margin_id}
                    >
                        <Select
                            id="customer-profit-margin-id"
                            options={options}
                            value={form.data.profit_margin_id}
                            onChange={(value) => form.setData('profit_margin_id', value)}
                            placeholder={t('elegir')}
                        />
                    </Field>
                    <FormActions>
                        <Button
                            type="submit"
                            disabled={form.processing || form.data.profit_margin_id === ''}
                        >
                            {t('asignar')}
                        </Button>
                    </FormActions>
                </form>
            ) : null}

            {assignedProfitMargins.length === 0 ? (
                <p className="text-sm text-slate-600">{t('sin_margenes_asignados')}</p>
            ) : (
                <ul className="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    {assignedProfitMargins.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div className="min-w-0">
                                <p className="font-medium text-slate-900">{row.profit_margin_name}</p>
                                <p className="text-sm text-slate-600">
                                    {row.margin_rate !== null && row.margin_rate !== undefined
                                        ? `${row.margin_rate} %`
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
                title={t('confirmar_quitar_margen_cliente')}
                confirmLabel={t('quitar')}
                onConfirm={confirmDetach}
            />
        </div>
    );
}
