import { router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useCallback, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { patchJson } from '@/lib/http';
import type { WorkplaceRow } from '@/Pages/Admin/Workplaces/Index';

type Props = {
    /** `/admin/companies/customers/{id}/workplaces` o providers. */
    baseUrl: string;
    persistKey: string;
    refreshKey: number;
    onRefresh: () => void;
    onEdit: (row: WorkplaceRow) => void;
    canManage: boolean;
};

/** Tab Centros de trabajo: sedes de la Company contraparte del vínculo CP. */
export default function CommercialLinkWorkplacesPanel({
    baseUrl,
    persistKey,
    refreshKey,
    onRefresh,
    onEdit,
    canManage,
}: Props) {
    const { t } = useTranslation();

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('direccion'),
                field: 'address',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('cp'),
                field: 'cp',
                width: 90,
                headerFilterKind: 'string',
            },
            {
                title: t('poblacion'),
                field: 'town_name',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
            {
                title: t('provincia'),
                field: 'province_name',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
            {
                title: t('pais'),
                field: 'country_name',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
            {
                title: t('principal'),
                field: 'featured',
                width: 110,
                formatter: (cell) => (cell.getValue() ? t('si') : t('no')),
            },
            {
                title: t('estado'),
                field: 'status',
                width: 120,
                formatter: (cell) =>
                    cell.getValue() === 'active' ? t('activo') : t('inactivo'),
            },
        ],
        [t],
    );

    const rowActions = useCallback(
        (row: WorkplaceRow): Array<RowAction<WorkplaceRow> | false> => [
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

                    return { status: status as WorkplaceRow['status'] };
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
        [baseUrl, canManage, onEdit, onRefresh],
    );

    return (
        <div data-testid="commercial-link-workplaces">
            <ServerTable<WorkplaceRow>
                key={refreshKey}
                endpoint={`${baseUrl}/table`}
                persistKey={persistKey}
                columns={columns}
                rowActions={rowActions}
            />
        </div>
    );
}
