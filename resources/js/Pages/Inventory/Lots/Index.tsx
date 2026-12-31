import { router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Eye, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate, formatDecimal } from '@/lib/format';
import { getJson } from '@/lib/http';
import type { LotProductRow, LotSubline } from '@/types/inventory';

type LotCan = {
    create?: boolean;
    delete?: boolean;
    viewAny?: boolean;
};

type Props = {
    can?: LotCan;
};

export default function Index({ can }: Props) {
    const { t, i18n } = useTranslation();
    const { errors } = usePage().props as { errors?: Record<string, string> };
    const canCreate = can?.create ?? false;
    const canViewAny = can?.viewAny ?? false;
    const [refreshKey, setRefreshKey] = useState(0);
    const [expandedId, setExpandedId] = useState<number | null>(null);
    const [sublines, setSublines] = useState<LotSubline[]>([]);
    const [pendingDelete, setPendingDelete] = useState<LotSubline | null>(null);

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('producto'),
                field: 'product_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('referencia'),
                field: 'product_ref',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
            {
                title: t('lotes_cantidad'),
                field: 'lots_count',
                width: 120,
                headerFilterKind: 'number',
            },
        ],
        [t],
    );

    const loadSublines = async (productId: number) => {
        const payload = await getJson<{ data: LotSubline[] }>(
            `/admin/stocks/lots/products/${productId}/lots`,
        );
        setSublines(payload.data);
        setExpandedId(productId);
    };

    const rowActions = (row: LotProductRow): Array<RowAction<LotProductRow> | false> => [
        {
            id: 'expand',
            icon: expandedId === row.id ? ChevronDown : ChevronRight,
            labelKey: 'lotes_desplegar',
            onClick: async () => {
                if (expandedId === row.id) {
                    setExpandedId(null);
                    setSublines([]);
                    return;
                }

                try {
                    await loadSublines(row.id);
                } catch (error) {
                    toast.error(error instanceof Error ? error.message : String(error));
                }
            },
        },
    ];

    const confirmDelete = () => {
        if (pendingDelete === null) {
            return;
        }

        const lotId = pendingDelete.id;
        setPendingDelete(null);

        router.delete(`/admin/stocks/lots/${lotId}`, {
            preserveScroll: true,
            onSuccess: () => {
                setRefreshKey((value) => value + 1);
                if (expandedId !== null) {
                    void loadSublines(expandedId);
                }
            },
        });
    };

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'lotes',
                suboptionKey: 'dashboard',
                optionHref: '/admin/stocks/lots',
            }}
            showBack={false}
            actions={
                canCreate
                    ? [
                          {
                              type: 'button',
                              labelKey: 'lote_nuevo',
                              icon: Plus,
                              onClick: () => router.visit('/admin/stocks/lots/create'),
                          },
                      ]
                    : []
            }
        >
            {errors?.lot ? (
                <p className="mb-4 text-sm text-red-600" role="alert">
                    {errors.lot}
                </p>
            ) : null}

            <ServerTable<LotProductRow>
                key={refreshKey}
                endpoint="/admin/stocks/lots/table"
                columns={columns}
                persistKey="inventory.lots"
                exportable={false}
                rowActions={rowActions}
            />

            {expandedId !== null ? (
                <section className="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                    <h2 className="mb-3 text-sm font-semibold text-slate-900">{t('lotes')}</h2>
                    {sublines.length === 0 ? (
                        <p className="text-sm text-slate-500">{t('lotes_sin_lotes')}</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead>
                                    <tr className="border-b border-slate-200 text-left">
                                        <th className="px-3 py-2 font-medium">{t('codigo')}</th>
                                        <th className="px-3 py-2 font-medium">{t('fecha')}</th>
                                        <th className="px-3 py-2 text-center font-medium">
                                            {t('saldo')}
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            {t('lote_ubicaciones')}
                                        </th>
                                        <th className="px-3 py-2 text-center font-medium">
                                            {t('acciones')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {sublines.map((lot) => (
                                        <tr key={lot.id} className="border-b border-slate-100">
                                            <td className="px-3 py-2">{lot.code}</td>
                                            <td className="px-3 py-2">
                                                {formatDate(lot.created_at, i18n.language)}
                                            </td>
                                            <td className="px-3 py-2 text-right font-mono">
                                                {formatDecimal(lot.balance, 3, i18n.language)}
                                            </td>
                                            <td className="px-3 py-2">
                                                {lot.locations
                                                    .map(
                                                        (location) =>
                                                            `${location.store_name} (${formatDecimal(location.balance, 3, i18n.language)})`,
                                                    )
                                                    .join(', ')}
                                            </td>
                                            <td className="px-3 py-2">
                                                <div className="flex justify-center gap-2">
                                                    {canViewAny ? (
                                                        <button
                                                            type="button"
                                                            className="tabulator-actions-btn"
                                                            title={t('ver_detalle')}
                                                            aria-label={t('ver_detalle')}
                                                            onClick={() =>
                                                                router.visit(
                                                                    `/admin/stocks/lots/${lot.id}/history`,
                                                                )
                                                            }
                                                        >
                                                            <Eye size={14} strokeWidth={2} aria-hidden />
                                                        </button>
                                                    ) : null}
                                                    {lot.can_delete ? (
                                                        <button
                                                            type="button"
                                                            className="tabulator-actions-btn"
                                                            title={t('eliminar')}
                                                            aria-label={t('eliminar')}
                                                            onClick={() => setPendingDelete(lot)}
                                                        >
                                                            <Trash2
                                                                size={14}
                                                                strokeWidth={2}
                                                                aria-hidden
                                                            />
                                                        </button>
                                                    ) : null}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            ) : null}

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingDelete(null);
                    }
                }}
                title={t('eliminar')}
                description={pendingDelete?.code}
                onConfirm={confirmDelete}
            />
        </AppLayout>
    );
}
