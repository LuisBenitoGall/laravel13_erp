import { Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import { Field, FormActions, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import type { WorksiteRow } from '@/types/admin';

import { useWorksiteProfitMarginPool } from '../hooks/useWorksiteProfitMarginPool';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    worksite: WorksiteRow | null;
    canManage: boolean;
};

/**
 * Modal pool CC×provider márgenes (circuito cliente): Select+asignar + tabla
 * (Por defecto / Marcar por defecto / Trash2+ConfirmDialog).
 */
export default function WorksiteProfitMarginsDialog({
    open,
    onOpenChange,
    worksite,
    canManage,
}: Props) {
    const { t } = useTranslation();
    const baseUrl = worksite
        ? `/admin/companies/worksites/${worksite.id}/profit-margins`
        : '';

    const {
        form,
        assigned,
        options,
        loading,
        pendingDelete,
        setPendingDelete,
        onAssign,
        setDefault,
        confirmDetach,
        resetForm,
    } = useWorksiteProfitMarginPool({
        baseUrl,
        enabled: open && worksite !== null,
    });

    useEffect(() => {
        if (!open || worksite === null) {
            return;
        }

        resetForm();
        // eslint-disable-next-line react-hooks/exhaustive-deps -- solo open/id
    }, [open, worksite?.id]);

    return (
        <>
            <Dialog open={open} onOpenChange={onOpenChange}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {t('margenes_beneficio')}
                            {worksite ? (
                                <>
                                    <span className="text-slate-400"> · </span>
                                    {worksite.name}
                                </>
                            ) : null}
                        </DialogTitle>
                    </DialogHeader>

                    {open && worksite ? (
                        <div className="space-y-4">
                            {canManage && options.length > 0 ? (
                                <form onSubmit={onAssign} className="space-y-3">
                                    <Field
                                        label={t('asignar_margen_beneficio')}
                                        htmlFor="worksite-margins-dialog-profit-margin-id"
                                        fieldKey="profit_margin_id"
                                        error={form.errors.profit_margin_id}
                                    >
                                        <Select
                                            id="worksite-margins-dialog-profit-margin-id"
                                            options={options}
                                            value={form.data.profit_margin_id}
                                            onChange={(value) =>
                                                form.setData('profit_margin_id', value)
                                            }
                                            placeholder={t('elegir')}
                                        />
                                    </Field>
                                    <FormActions>
                                        <Button
                                            type="submit"
                                            disabled={
                                                form.processing || form.data.profit_margin_id === ''
                                            }
                                        >
                                            {t('asignar')}
                                        </Button>
                                    </FormActions>
                                </form>
                            ) : null}

                            {loading && assigned.length === 0 ? (
                                <p className="text-sm text-slate-600">{t('cargando')}</p>
                            ) : assigned.length === 0 ? (
                                <p className="text-sm text-slate-600">{t('sin_margenes_asignados')}</p>
                            ) : (
                                <div className="overflow-x-auto rounded-lg border border-slate-200">
                                    <table className="w-full min-w-[28rem] text-left text-sm">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                                            <tr>
                                                <th className="px-3 py-2 font-medium">{t('nombre')}</th>
                                                <th className="px-3 py-2 font-medium">
                                                    {t('margen_beneficio')}
                                                </th>
                                                <th className="px-3 py-2 font-medium">
                                                    {t('por_defecto')}
                                                </th>
                                                {canManage ? (
                                                    <th className="px-3 py-2 font-medium">
                                                        <span className="sr-only">{t('acciones')}</span>
                                                    </th>
                                                ) : null}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {assigned.map((row) => (
                                                <tr key={row.id}>
                                                    <td className="px-3 py-2 font-medium text-slate-900">
                                                        {row.profit_margin_name}
                                                    </td>
                                                    <td className="px-3 py-2 text-slate-600">
                                                        {row.margin_rate !== null &&
                                                        row.margin_rate !== undefined
                                                            ? `${row.margin_rate} %`
                                                            : '—'}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        {row.is_default ? (
                                                            <span className="text-xs font-medium text-amber-700">
                                                                {t('por_defecto')}
                                                            </span>
                                                        ) : canManage ? (
                                                            <Button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                onClick={() => setDefault(row)}
                                                            >
                                                                {t('marcar_por_defecto')}
                                                            </Button>
                                                        ) : (
                                                            '—'
                                                        )}
                                                    </td>
                                                    {canManage ? (
                                                        <td className="px-3 py-2 text-right">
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
                                                        </td>
                                                    ) : null}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    ) : null}
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(openConfirm) => {
                    if (!openConfirm) {
                        setPendingDelete(null);
                    }
                }}
                title={t('confirmar_quitar_margen_cc')}
                confirmLabel={t('quitar')}
                onConfirm={confirmDetach}
            />
        </>
    );
}
