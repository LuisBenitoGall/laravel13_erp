import { router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import { Button } from '@/Components/ui/button';

import type { PremiumProductOption, PremiumProductRow } from './PremiumProductDialog';

type Props = {
    baseUrl: string;
    rateField: 'discount_rate' | 'margin_rate';
    rateLabelKey: string;
    rows: PremiumProductRow[];
    canUpdate: boolean;
    onEdit: (row: PremiumProductRow) => void;
};

export default function PremiumProductsPanel({
    baseUrl,
    rateField,
    rateLabelKey,
    rows,
    canUpdate,
    onEdit,
}: Props) {
    const { t } = useTranslation();
    const [pendingDelete, setPendingDelete] = useState<PremiumProductRow | null>(null);

    const confirmDetach = () => {
        if (!canUpdate || pendingDelete === null) {
            return;
        }

        const id = pendingDelete.id;
        setPendingDelete(null);
        router.delete(`${baseUrl}/${id}`, { preserveScroll: true });
    };

    return (
        <div
            className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
            data-testid="premium-products-panel"
        >
            <div>
                <h2 className="text-sm font-semibold text-slate-900">{t('productos_premium')}</h2>
                <p className="mt-1 text-sm text-slate-600">{t('productos_premium_ayuda')}</p>
            </div>

            {rows.length === 0 ? (
                <p className="text-sm text-slate-600" data-testid="premium-products-empty">
                    {t('productos_premium_vacio')}
                </p>
            ) : (
                <div className="overflow-x-auto rounded-lg border border-slate-200">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th className="px-3 py-2 font-medium">{t('referencia')}</th>
                                <th className="px-3 py-2 font-medium">{t('nombre')}</th>
                                <th className="px-3 py-2 text-right font-medium">{t(rateLabelKey)}</th>
                                {canUpdate ? (
                                    <th className="w-px whitespace-nowrap px-3 py-2 text-center font-medium">
                                        {t('acciones')}
                                    </th>
                                ) : null}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {rows.map((row) => (
                                <tr key={row.id} data-testid="premium-products-row">
                                    <td className="px-3 py-2 text-slate-800">{row.product_ref || '—'}</td>
                                    <td className="px-3 py-2 text-slate-800">{row.product_name}</td>
                                    <td className="px-3 py-2 text-right font-mono text-slate-800">
                                        {row[rateField]} %
                                    </td>
                                    {canUpdate ? (
                                        <td className="w-px whitespace-nowrap px-3 py-2">
                                            <div className="flex items-center justify-end gap-1.5">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    className="h-7 w-7 border border-brand bg-brand text-white hover:bg-brand-hover hover:text-white"
                                                    title={t('editar')}
                                                    aria-label={t('editar')}
                                                    onClick={() => onEdit(row)}
                                                >
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    className="h-7 w-7 border border-red-200 bg-red-100 text-red-700 hover:bg-red-200 hover:text-red-800"
                                                    title={t('quitar')}
                                                    aria-label={t('quitar')}
                                                    onClick={() => setPendingDelete(row)}
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </td>
                                    ) : null}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingDelete(null);
                    }
                }}
                title={t('confirmar_quitar_producto_premium')}
                confirmLabel={t('quitar')}
                onConfirm={confirmDetach}
            />
        </div>
    );
}

export type { PremiumProductOption, PremiumProductRow };
