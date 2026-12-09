import { router } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useCallback, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, {
    type ColumnDef,
    type MassAction,
    type RowAction,
} from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import { patchJson } from '@/lib/http';
import type { WorksiteLocationRow } from '@/types/admin';

type Props = {
    /** Nested URL base …/locations (sesión o CP). */
    baseUrl: string;
    persistKey?: string;
    /** Cambia para forzar recarga del ServerTable (alta/edición desde el modal). */
    refreshKey: number;
    onRefresh: () => void;
    onEdit: (row: WorksiteLocationRow) => void;
    /** Toggle / edit / mass status. Default true (Edit sesión). */
    canManage?: boolean;
    canDelete?: boolean;
};

export default function WorksiteLocationsPanel({
    baseUrl,
    persistKey = 'admin.worksites.locations',
    refreshKey,
    onRefresh,
    onEdit,
    canManage = true,
    canDelete = true,
}: Props) {
    const { t, i18n } = useTranslation();

    const toastFirstError = useCallback((errors: Record<string, string>): void => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    const columns = useMemo<ColumnDef[]>(
        () => [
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
                title: t('fecha_alta'),
                field: 'created_at',
                widthGrow: 1,
                valueKind: 'date',
                formatter: fmt.date(i18n.language),
            },
            {
                title: t('principal'),
                field: 'featured',
                width: 110,
                formatter: (cell) => (cell.getValue() ? t('si') : ''),
            },
        ],
        [i18n.language, t],
    );

    // useCallback: identidad estable; si rowActions cambia, ServerTable recrea Tabulator.
    const rowActions = useCallback(
        (row: WorksiteLocationRow): Array<RowAction<WorksiteLocationRow> | false> => [
            canManage && {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_current, checked) => {
                    const status = checked ? 'active' : 'inactive';
                    const result = await patchJson<{ status: string }>(
                        `${baseUrl}/${row.id}/status`,
                        {
                            status,
                        },
                    );

                    return { status: result.status as WorksiteLocationRow['status'] };
                },
            },
            canManage && {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: (current) => onEdit(current),
            },
            canDelete && {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: true,
                onClick: (current) => {
                    router.delete(`${baseUrl}/${current.id}`, {
                        preserveScroll: true,
                        preserveState: true,
                        onSuccess: onRefresh,
                        onError: toastFirstError,
                    });
                },
            },
        ],
        [baseUrl, canDelete, canManage, onEdit, onRefresh, toastFirstError],
    );

    const massActions = useMemo<MassAction<WorksiteLocationRow>[]>(() => {
        if (!canManage) {
            return [];
        }

        const bulkStatus = (rows: WorksiteLocationRow[], status: WorksiteLocationRow['status']) => {
            router.post(
                `${baseUrl}/bulk-status`,
                { ids: rows.map((row) => row.id), status },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: onRefresh,
                    onError: toastFirstError,
                },
            );
        };

        return [
            {
                id: 'activate',
                labelKey: 'activar',
                onAction: (rows) => bulkStatus(rows, 'active'),
            },
            {
                id: 'deactivate',
                labelKey: 'desactivar',
                onAction: (rows) => bulkStatus(rows, 'inactive'),
            },
            ...(canDelete
                ? [
                      {
                          id: 'delete',
                          labelKey: 'eliminar',
                          variant: 'danger' as const,
                          confirm: { titleKey: 'confirmar_eliminar_direcciones_masivo' },
                          onAction: (rows: WorksiteLocationRow[]) => {
                              router.post(
                                  `${baseUrl}/bulk-delete`,
                                  { ids: rows.map((row) => row.id) },
                                  {
                                      preserveScroll: true,
                                      preserveState: true,
                                      onSuccess: onRefresh,
                                      onError: toastFirstError,
                                  },
                              );
                          },
                      },
                  ]
                : []),
        ];
    }, [baseUrl, canDelete, canManage, onRefresh, toastFirstError]);

    return (
        <ServerTable<WorksiteLocationRow>
            key={refreshKey}
            endpoint={`${baseUrl}/table`}
            columns={columns}
            persistKey={persistKey}
            exportable={false}
            rowActions={rowActions}
            massActions={massActions}
        />
    );
}
