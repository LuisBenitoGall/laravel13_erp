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
    worksiteId: number;
    /** Cambia para forzar recarga del ServerTable (alta/edición desde el modal). */
    refreshKey: number;
    onRefresh: () => void;
    onEdit: (row: WorksiteLocationRow) => void;
    canDelete: boolean;
};

export default function WorksiteLocationsPanel({
    worksiteId,
    refreshKey,
    onRefresh,
    onEdit,
    canDelete,
}: Props) {
    const { t, i18n } = useTranslation();
    const baseUrl = `/admin/companies/worksites/${worksiteId}/locations`;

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
                field: 'address_label',
                widthGrow: 3,
                headerSort: false,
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
                width: 130,
                formatter: (cell) => (cell.getValue() ? t('si') : ''),
            },
        ],
        [i18n.language, t],
    );

    // useCallback: identidad estable; si rowActions cambia, ServerTable recrea Tabulator.
    const rowActions = useCallback(
        (row: WorksiteLocationRow): Array<RowAction<WorksiteLocationRow> | false> => [
            {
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
            {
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
        [baseUrl, canDelete, onEdit, onRefresh, toastFirstError],
    );

    const massActions = useMemo<MassAction<WorksiteLocationRow>[]>(() => {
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
    }, [baseUrl, canDelete, onRefresh, toastFirstError]);

    return (
        <ServerTable<WorksiteLocationRow>
            key={refreshKey}
            endpoint={`/admin/companies/worksites/${worksiteId}/locations/table`}
            columns={columns}
            persistKey="admin.worksites.locations"
            exportable={false}
            rowActions={rowActions}
            massActions={massActions}
        />
    );
}
