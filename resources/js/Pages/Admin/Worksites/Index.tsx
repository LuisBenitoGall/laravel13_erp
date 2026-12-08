import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import { patchJson } from '@/lib/http';
import type { WorksiteRow } from '@/types/admin';

export default function Index() {
    const { t, i18n } = useTranslation();
    const [tableKey, setTableKey] = useState(0);

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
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
                title: t('centro_facturacion'),
                field: 'billing_center',
                width: 170,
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
                width: 120,
                headerFilterKind: 'select',
                headerFilterValues: {
                    active: t('activo'),
                    inactive: t('inactivo'),
                },
                formatter: (cell) => (cell.getValue() === 'active' ? t('activo') : t('inactivo')),
            },
        ],
        [i18n.language, t],
    );

    const rowActions = (row: WorksiteRow): Array<RowAction<WorksiteRow>> => [
        {
            id: 'toggle-status',
            kind: 'toggle',
            labelKey: row.status === 'active' ? 'desactivar' : 'activar',
            checked: row.status === 'active',
            onToggle: async (_current, checked) => {
                const status = checked ? 'active' : 'inactive';
                await patchJson<{ status: string }>(`/admin/companies/worksites/${row.id}/status`, {
                    status,
                });

                return { status: status as WorksiteRow['status'] };
            },
        },
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/companies/worksites/${current.id}/edit`),
        },
        {
            id: 'delete',
            labelKey: 'eliminar',
            variant: 'danger',
            confirm: true,
            onClick: (current) => {
                router.delete(`/admin/companies/worksites/${current.id}`, {
                    preserveScroll: true,
                    onSuccess: () => setTableKey((key) => key + 1),
                    onError: (errors) => {
                        const message = Object.values(errors)[0];
                        if (message) {
                            toast.error(String(message));
                        }
                    },
                });
            },
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'centros_de_coste',
                suboptionKey: 'dashboard',
                optionHref: '/admin/companies/worksites',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'nuevo_centro_coste',
                    icon: Plus,
                    onClick: () => router.visit('/admin/companies/worksites/create'),
                },
            ]}
        >
            <ServerTable<WorksiteRow>
                key={tableKey}
                endpoint="/admin/companies/worksites/table"
                columns={columns}
                persistKey="admin.worksites"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
