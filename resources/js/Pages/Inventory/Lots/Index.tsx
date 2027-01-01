import { router, usePage } from '@inertiajs/react';
import { Eye, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import ServerTable, {
    type ColumnDef,
    type NestedRowsConfig,
} from '@/Components/Table/ServerTable';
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
    const [reloadNonce, setReloadNonce] = useState(0);
    const [nestedReloadNonce, setNestedReloadNonce] = useState(0);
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

    const nestedRows = useMemo<NestedRowsConfig<LotProductRow, LotSubline>>(
        () => ({
            load: async (row) => {
                const payload = await getJson<{ data: LotSubline[] }>(
                    `/admin/stocks/lots/products/${row.id}/lots`,
                );

                return payload.data;
            },
            columns: [
                {
                    title: t('codigo'),
                    field: 'code',
                },
                {
                    title: t('fecha'),
                    field: 'created_at',
                    valueKind: 'date',
                    formatter: (cell) => formatDate(cell.getValue() as string | null, i18n.language),
                },
                {
                    title: t('saldo'),
                    field: 'balance',
                    valueKind: 'number',
                    formatter: (cell) =>
                        formatDecimal(String(cell.getValue() ?? ''), 3, i18n.language),
                },
                {
                    title: t('lote_ubicaciones'),
                    field: 'locations',
                    formatter: (cell) => {
                        const locations = (cell.getValue() ?? []) as LotSubline['locations'];

                        return locations
                            .map(
                                (location) =>
                                    `${location.store_name} (${formatDecimal(location.balance, 3, i18n.language)})`,
                            )
                            .join(', ');
                    },
                },
            ],
            rowActions: (lot) => [
                canViewAny
                    ? {
                          id: 'view',
                          icon: Eye,
                          labelKey: 'ver_detalle',
                          onClick: () => router.visit(`/admin/stocks/lots/${lot.id}/history`),
                      }
                    : false,
                lot.can_delete
                    ? {
                          id: 'delete',
                          icon: Trash2,
                          labelKey: 'eliminar',
                          variant: 'danger',
                          onClick: () => setPendingDelete(lot),
                      }
                    : false,
            ],
            emptyLabelKey: 'lotes_sin_lotes',
            expandLabelKey: 'lotes_desplegar',
            reloadNonce: nestedReloadNonce,
        }),
        [canViewAny, i18n.language, nestedReloadNonce, t],
    );

    const confirmDelete = () => {
        if (pendingDelete === null) {
            return;
        }

        const lotId = pendingDelete.id;
        setPendingDelete(null);

        router.delete(`/admin/stocks/lots/${lotId}`, {
            preserveScroll: true,
            onSuccess: () => {
                setReloadNonce((value) => value + 1);
                setNestedReloadNonce((value) => value + 1);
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

            <ServerTable<LotProductRow, LotSubline>
                endpoint="/admin/stocks/lots/table"
                columns={columns}
                persistKey="inventory.lots"
                exportable={false}
                nestedRows={nestedRows}
                actionsColumnSlots={1}
                reloadNonce={reloadNonce}
            />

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
