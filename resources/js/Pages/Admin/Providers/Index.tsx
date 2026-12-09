import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import AppLayout from '@/Layouts/AppLayout';

export type ProviderRow = {
    id: number;
    provider_name: string | null;
    provider_nif: string | null;
};

export default function Index() {
    const { t } = useTranslation();

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('proveedor_empresa'),
                field: 'provider_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('nif'),
                field: 'provider_nif',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
        ],
        [t],
    );

    const rowActions = (): Array<RowAction<ProviderRow>> => [
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/companies/providers/${current.id}/edit`),
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'proveedores',
                suboptionKey: 'dashboard',
                optionHref: '/admin/companies/providers',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'proveedor_nuevo',
                    icon: Plus,
                    onClick: () => router.visit('/admin/companies/providers/create'),
                },
            ]}
        >
            <ServerTable<ProviderRow>
                endpoint="/admin/companies/providers/table"
                columns={columns}
                persistKey="admin.providers"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
