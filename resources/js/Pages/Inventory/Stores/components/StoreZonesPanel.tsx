import { router } from '@inertiajs/react';
import { Boxes, Pencil } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import { Button } from '@/Components/ui/button';
import { patchJson } from '@/lib/http';
import type { StoreMapSegment, StoreRow, StoreZoneRow } from '@/types/inventory';

const SEGMENT_LABEL: Record<StoreMapSegment, string> = {
    aisle: 'pasillo',
    rack: 'estanteria',
    level: 'nivel',
    slot: 'hueco',
};

type Props = {
    store: StoreRow;
    reloadNonce: number;
    onEdit: (zone: StoreZoneRow) => void;
    onMapEnabled: (hasMap: boolean) => void;
};

export default function StoreZonesPanel({ store, reloadNonce, onEdit, onMapEnabled }: Props) {
    const { t, i18n } = useTranslation();
    const [enabling, setEnabling] = useState(false);

    const baseUrl = `/admin/stocks/stores/${store.id}/zones`;

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('codigo'),
                field: 'code',
                width: 120,
                headerFilterKind: 'string',
            },
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('plantilla'),
                field: 'segments',
                widthGrow: 2,
                formatter: (cell) => {
                    const value = cell.getValue() as StoreMapSegment[] | undefined;

                    return Array.isArray(value)
                        ? value.map((segment) => t(SEGMENT_LABEL[segment] ?? segment)).join(' · ')
                        : '';
                },
            },
            {
                title: t('creado'),
                field: 'created_at',
                width: 140,
                headerFilterKind: 'date',
                formatter: fmt.date(i18n.language),
            },
        ],
        [i18n.language, t],
    );

    const rowActions = useCallback(
        (row: StoreZoneRow): Array<RowAction<StoreZoneRow> | false> => [
            {
                id: 'bins',
                icon: Boxes,
                labelKey: 'huecos',
                onClick: (current) =>
                    router.visit(
                        `/admin/stocks/stores/${store.id}/zones/${current.id}/bins`,
                    ),
            },
            {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: (current) => onEdit(current),
            },
        ],
        [onEdit, store.id],
    );

    const enableMap = async () => {
        setEnabling(true);

        try {
            const result = await patchJson<{ has_map: boolean }>(
                `/admin/stocks/stores/${store.id}/map`,
                {},
            );
            onMapEnabled(result.has_map);
        } catch (error) {
            toast.error(error instanceof Error ? error.message : String(error));
        } finally {
            setEnabling(false);
        }
    };

    if (!store.has_map) {
        return (
            <div className="space-y-4">
                <p className="text-sm text-slate-600">{t('almacen_mapa_apagado')}</p>
                <Button type="button" onClick={() => void enableMap()} disabled={enabling}>
                    {t('encender_mapa')}
                </Button>
            </div>
        );
    }

    return (
        <ServerTable<StoreZoneRow>
            endpoint={`${baseUrl}/table`}
            columns={columns}
            persistKey={`inventory.stores.${store.id}.zones`}
            exportable={false}
            rowActions={rowActions}
            actionsColumnSlots={2}
            reloadNonce={reloadNonce}
        />
    );
}
