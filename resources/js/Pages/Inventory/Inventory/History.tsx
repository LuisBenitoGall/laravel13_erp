import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import ServerTable, { type ColumnDef } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import type { InventoryHistoryRow } from '@/types/inventory';

type Props = {
    product: { id: number; name: string };
    lot?: { id: number; code: string };
};

export default function History({ product, lot }: Props) {
    const { t, i18n } = useTranslation();
    const isLotHistory = lot !== undefined;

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
                optionKey: isLotHistory ? 'lotes' : 'inventario',
                suboptionKey: isLotHistory ? 'lote_historico' : 'inventario_historico',
                optionHref: isLotHistory ? '/admin/stocks/lots' : '/admin/stocks/inventory',
            }}
            backHref={isLotHistory ? '/admin/stocks/lots' : '/admin/stocks/inventory'}
        >
            <RecordSummary
                titleKey={isLotHistory ? 'lote_historico_titulo' : 'inventario_historico_titulo'}
                titleParams={isLotHistory ? { code: lot.code } : { name: product.name }}
                fields={[
                    { labelKey: 'producto', value: product.name },
                    ...(isLotHistory ? [{ labelKey: 'lote', value: lot.code }] : []),
                ]}
            />

            <ServerTable<InventoryHistoryRow>
                endpoint={
                    isLotHistory
                        ? `/admin/stocks/lots/${lot.id}/history/table`
                        : `/admin/stocks/inventory/${product.id}/history/table`
                }
                columns={columns}
                persistKey={
                    isLotHistory
                        ? `inventory.lots.${lot.id}.history`
                        : `inventory.inventory.${product.id}.history`
                }
                exportable={false}
            />
        </AppLayout>
    );
}
