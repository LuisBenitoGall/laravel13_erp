import { router } from '@inertiajs/react';
import { BadgePercent, MapPin, Pencil } from 'lucide-react';
import { useCallback, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { patchJson } from '@/lib/http';
import type { WorksiteRow } from '@/types/admin';

type PricingMode = 'none' | 'discount' | 'margin';

type Props = {
    baseUrl: string;
    persistKey: string;
    refreshKey: number;
    onRefresh: () => void;
    onEdit: (row: WorksiteRow) => void;
    onOpenLocations: (row: WorksiteRow) => void;
    onOpenTariffs?: (row: WorksiteRow) => void;
    onOpenProfitMargins?: (row: WorksiteRow) => void;
    canManage: boolean;
    /** Modalidad del CP: oculta botón precios si none; tarifas / márgenes según mode. */
    pricingMode?: PricingMode;
};

/** Tab Centros de coste: Worksites de la Company contraparte del vínculo CP. */
export default function CommercialLinkWorksitesPanel({
    baseUrl,
    persistKey,
    refreshKey,
    onRefresh,
    onEdit,
    onOpenLocations,
    onOpenTariffs,
    onOpenProfitMargins,
    canManage,
    pricingMode = 'none',
}: Props) {
    const { t } = useTranslation();
    const showPricingAction = pricingMode === 'discount' || pricingMode === 'margin';

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('centro_facturacion'),
                field: 'billing_center',
                width: 150,
                headerFilterKind: 'select',
                headerFilterValues: {
                    true: t('si'),
                    false: t('no'),
                },
                formatter: (cell) => (cell.getValue() ? t('si') : t('no')),
            },
            {
                title: t('estado'),
                field: 'status',
                width: 110,
                headerFilterKind: 'select',
                headerFilterValues: {
                    active: t('activo'),
                    inactive: t('inactivo'),
                },
                formatter: (cell) => (cell.getValue() === 'active' ? t('activo') : t('inactivo')),
            },
        ],
        [t],
    );

    const rowActions = useCallback(
        (row: WorksiteRow): Array<RowAction<WorksiteRow> | false> => [
            {
                id: 'locations',
                icon: MapPin,
                labelKey: 'direcciones',
                onClick: (current) => onOpenLocations(current),
            },
            pricingMode === 'discount' && canManage && onOpenTariffs
                ? {
                      id: 'tariffs',
                      icon: BadgePercent,
                      labelKey: 'tarifas',
                      onClick: (current) => onOpenTariffs(current),
                  }
                : false,
            pricingMode === 'margin' && canManage && onOpenProfitMargins
                ? {
                      id: 'profit-margins',
                      icon: BadgePercent,
                      labelKey: 'margenes_beneficio',
                      onClick: (current) => onOpenProfitMargins(current),
                  }
                : false,
            canManage && {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_current, checked) => {
                    const status = checked ? 'active' : 'inactive';
                    await patchJson<{ status: string }>(`${baseUrl}/${row.id}/status`, {
                        status,
                    });

                    return { status: status as WorksiteRow['status'] };
                },
            },
            canManage && {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: (current) => onEdit(current),
            },
            canManage && {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: true,
                onClick: (current) => {
                    router.delete(`${baseUrl}/${current.id}`, {
                        preserveScroll: true,
                        preserveState: true,
                        onSuccess: onRefresh,
                        onError: (errors) => {
                            const message = Object.values(errors)[0];
                            if (message) {
                                toast.error(String(message));
                            }
                        },
                    });
                },
            },
        ],
        [
            baseUrl,
            canManage,
            onEdit,
            onOpenLocations,
            onOpenProfitMargins,
            onOpenTariffs,
            onRefresh,
            pricingMode,
        ],
    );

    // 1 toggle + botones (Direcciones [+ precios] + Editar + Eliminar).
    const actionsColumnSlots = canManage ? (showPricingAction ? 5 : 4) : 1;

    return (
        <div data-testid="commercial-link-worksites">
            <ServerTable<WorksiteRow>
                key={refreshKey}
                endpoint={`${baseUrl}/table`}
                persistKey={persistKey}
                columns={columns}
                rowActions={rowActions}
                actionsColumnSlots={actionsColumnSlots}
            />
        </div>
    );
}
