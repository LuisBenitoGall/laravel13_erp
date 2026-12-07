import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import AppLayout from '@/Layouts/AppLayout';

export type WorksiteRow = {
    id: number;
    name: string;
    status: 'active' | 'inactive';
};

type CustomerProps = {
    id: number;
    customer_name?: string | null;
    pricing_mode: 'none' | 'discount' | 'margin';
};

type Props = {
    customer: CustomerProps;
};

export default function Index({ customer }: Props) {
    const { t } = useTranslation();
    const base = `/admin/companies/customers/${customer.id}/worksites`;

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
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

    const rowActions = (row: WorksiteRow): Array<RowAction<WorksiteRow>> => [
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`${base}/${current.id}/edit`),
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'obras',
                optionHref: '/admin/companies/customers',
            }}
            backHref={`/admin/companies/customers/${customer.id}/edit`}
            actions={[
                {
                    type: 'button',
                    labelKey: 'obra_nueva',
                    icon: Plus,
                    onClick: () => router.visit(`${base}/create`),
                },
            ]}
        >
            <div className="mb-4 space-y-1">
                <h2 className="text-lg font-semibold text-slate-900">
                    {t('obras_de_cliente', { name: customer.customer_name ?? '' })}
                </h2>
                <p className="text-sm text-slate-600">{t('obras_ayuda')}</p>
            </div>
            <ServerTable<WorksiteRow>
                endpoint={`${base}/table`}
                columns={columns}
                persistKey={`admin.customers.${customer.id}.worksites`}
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
