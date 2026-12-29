import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import ServerTable, { type ColumnDef } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import type { StoreRow, StoreStockRow } from '@/types/inventory';

type Props = {
    store: StoreRow;
};

export default function StoreStockPanel({ store }: Props) {
    const { t } = useTranslation();

    const columns = useMemo<ColumnDef[]>(() => {
        const base: ColumnDef[] = [
            {
                title: t('producto'),
                field: 'product_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
        ];

        if (store.has_map) {
            base.push({
                title: t('hueco'),
                field: 'bin_code',
                widthGrow: 2,
                headerFilterKind: 'string',
            });
        }

        base.push({
            title: t('cantidad'),
            field: 'quantity',
            width: 140,
            headerFilterKind: 'number',
            formatter: fmt.number(3),
        });

        if (!store.has_map) {
            base.push({
                title: t('unidad'),
                field: 'unit_name',
                width: 140,
            });
        }

        return base;
    }, [store.has_map, t]);

    return (
        <ServerTable<StoreStockRow>
            endpoint={`/admin/stocks/stores/${store.id}/stock/table`}
            columns={columns}
            persistKey={`inventory.stores.${store.id}.stock`}
            exportable={false}
        />
    );
}
