import { router } from '@inertiajs/react';
import { ArrowLeftRight, Eye, History, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import type { InventoryRow } from '@/types/inventory';

type InventoryCan = {
    viewAny?: boolean;
    create?: boolean;
};

type Props = {
    can?: InventoryCan;
};

export default function Index({ can }: Props) {
    const { t } = useTranslation();
    const canViewAny = can?.viewAny ?? false;
    const canCreate = can?.create ?? false;

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('producto'),
                field: 'product_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('almacen'),
                field: 'store_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('cantidad'),
                field: 'quantity',
                width: 140,
                headerFilterKind: 'number',
                formatter: fmt.number(3),
            },
            {
                title: t('unidad'),
                field: 'unit_name',
                width: 140,
            },
        ],
        [t],
    );

    const rowActions = (row: InventoryRow): Array<RowAction<InventoryRow> | false> => [
        {
            id: 'history',
            icon: History,
            labelKey: 'inventario_historico',
            onClick: () => router.visit(`/admin/stocks/inventory/${row.product_id}/history`),
        },
        canViewAny && {
            id: 'view',
            icon: Eye,
            labelKey: 'ver_detalle',
            onClick: () =>
                router.visit(`/admin/stocks/inventory/${row.product_id}/${row.store_id}`),
        },
        canCreate && {
            id: 'movements',
            icon: ArrowLeftRight,
            labelKey: 'inventario_puesto',
            onClick: () =>
                router.visit(`/admin/stocks/inventory/movements?product=${row.product_id}`),
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'inventario',
                suboptionKey: 'dashboard',
                optionHref: '/admin/stocks/inventory',
            }}
            showBack={false}
            actions={
                canCreate
                    ? [
                          {
                              type: 'button',
                              labelKey: 'inventario_nuevo',
                              icon: Plus,
                              onClick: () => router.visit('/admin/stocks/inventory/movements'),
                          },
                      ]
                    : []
            }
        >
            <ServerTable<InventoryRow>
                endpoint="/admin/stocks/inventory/table"
                columns={columns}
                persistKey="inventory.inventory"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
