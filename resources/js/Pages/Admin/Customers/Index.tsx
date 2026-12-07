import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import AppLayout from '@/Layouts/AppLayout';

export type CustomerRow = {
    id: number;
    customer_name: string | null;
    pricing_mode: 'none' | 'discount' | 'margin';
};

export default function Index() {
    const { t } = useTranslation();

    const modeLabel = (mode: CustomerRow['pricing_mode']): string => {
        if (mode === 'discount') {
            return t('cliente_modalidad_discount');
        }
        if (mode === 'margin') {
            return t('cliente_modalidad_margin');
        }

        return t('cliente_modalidad_none');
    };

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('cliente_empresa'),
                field: 'customer_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('cliente_modalidad_precio'),
                field: 'pricing_mode',
                widthGrow: 1,
                formatter: (cell) => modeLabel(cell.getValue() as CustomerRow['pricing_mode']),
            },
        ],
        [t],
    );

    const rowActions = (row: CustomerRow): Array<RowAction<CustomerRow>> => [
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/companies/customers/${current.id}/edit`),
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'dashboard',
                optionHref: '/admin/companies/customers',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'cliente_nuevo',
                    icon: Plus,
                    onClick: () => router.visit('/admin/companies/customers/create'),
                },
            ]}
        >
            <ServerTable<CustomerRow>
                endpoint="/admin/companies/customers/table"
                columns={columns}
                persistKey="admin.customers"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
