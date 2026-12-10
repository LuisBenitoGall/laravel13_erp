import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import AppLayout from '@/Layouts/AppLayout';
import { patchJson } from '@/lib/http';
import type { TariffRow } from '@/types/catalog';

export default function Index() {
    const { t } = useTranslation();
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
                title: t('descuento'),
                field: 'discount_rate',
                width: 120,
                headerFilterKind: 'string',
                formatter: (cell) => {
                    const value = cell.getValue();
                    return value === null || value === undefined || value === ''
                        ? ''
                        : `${String(value)} %`;
                },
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
        [t],
    );

    const rowActions = (row: TariffRow): Array<RowAction<TariffRow>> => [
        {
            id: 'toggle-status',
            kind: 'toggle',
            labelKey: row.status === 'active' ? 'desactivar' : 'activar',
            checked: row.status === 'active',
            onToggle: async (_current, checked) => {
                const status = checked ? 'active' : 'inactive';
                await patchJson<{ status: string }>(`/admin/products/tariffs/${row.id}/status`, {
                    status,
                });

                return { status: status as TariffRow['status'] };
            },
        },
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/products/tariffs/${current.id}/edit`),
        },
        {
            id: 'delete',
            labelKey: 'eliminar',
            variant: 'danger',
            confirm: true,
            onClick: (current) => {
                router.delete(`/admin/products/tariffs/${current.id}`, {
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
                optionKey: 'tarifas',
                suboptionKey: 'dashboard',
                optionHref: '/admin/products/tariffs',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'tarifa_nueva',
                    icon: Plus,
                    onClick: () => router.visit('/admin/products/tariffs/create'),
                },
            ]}
        >
            <ServerTable<TariffRow>
                key={tableKey}
                endpoint="/admin/products/tariffs/table"
                columns={columns}
                persistKey="catalog.tariffs"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
