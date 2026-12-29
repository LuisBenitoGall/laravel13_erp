import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import ServerTable, { type ColumnDef } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import type { InventoryBinRow, StoreRow } from '@/types/inventory';

type Props = {
    product: { id: number; name: string };
    store: StoreRow;
    quantity: string;
    unit_name: string | null;
    has_map: boolean;
};

export default function Show({ product, store, quantity, unit_name, has_map }: Props) {
    const { t } = useTranslation();

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('hueco'),
                field: 'code',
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
        ],
        [t],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'inventario',
                suboptionKey: 'ver_detalle',
                optionHref: '/admin/stocks/inventory',
            }}
            backHref="/admin/stocks/inventory"
        >
            <RecordSummary
                titleKey="inventario_detalle"
                titleParams={{ name: product.name }}
                fields={[
                    { labelKey: 'producto', value: product.name },
                    { labelKey: 'almacen', value: store.name },
                    { labelKey: 'cantidad', value: quantity },
                    { labelKey: 'unidad', value: unit_name ?? '' },
                ]}
            />

            {has_map ? (
                <ServerTable<InventoryBinRow>
                    endpoint={`/admin/stocks/inventory/${product.id}/${store.id}/table`}
                    columns={columns}
                    persistKey={`inventory.inventory.${product.id}.${store.id}.bins`}
                    exportable={false}
                />
            ) : null}
        </AppLayout>
    );
}
