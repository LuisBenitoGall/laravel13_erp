import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import ServerTable, { type ColumnDef } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import type { InventoryHistoryRow } from '@/types/inventory';

type Props = {
    product: { id: number; name: string };
};

export default function History({ product }: Props) {
    const { t, i18n } = useTranslation();

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('fecha'),
                field: 'created_at',
                width: 160,
                headerFilterKind: 'date',
                formatter: fmt.date(i18n.language),
            },
            {
                title: t('almacen'),
                field: 'store_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('tipo_movimiento'),
                field: 'movement_name',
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
                title: t('saldo'),
                field: 'result',
                width: 140,
                headerFilterKind: 'number',
                formatter: fmt.number(3),
            },
            {
                title: t('hueco'),
                field: 'bin_code',
                width: 140,
                headerFilterKind: 'string',
            },
        ],
        [i18n.language, t],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'inventario',
                suboptionKey: 'inventario_historico',
                optionHref: '/admin/stocks/inventory',
            }}
            backHref="/admin/stocks/inventory"
        >
            <RecordSummary
                titleKey="inventario_historico_titulo"
                titleParams={{ name: product.name }}
                fields={[{ labelKey: 'producto', value: product.name }]}
            />

            <ServerTable<InventoryHistoryRow>
                endpoint={`/admin/stocks/inventory/${product.id}/history/table`}
                columns={columns}
                persistKey={`inventory.inventory.${product.id}.history`}
                exportable={false}
            />
        </AppLayout>
    );
}
