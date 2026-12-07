import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import type { ProductPatternRow } from '@/types/catalog';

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
                headerFilterKind: 'date',
                formatter: fmt.date(i18n.language),
            },
            {
                title: t('vista_previa'),
                field: 'preview',
                width: 200,
                headerSort: false,
                // Mono solo en celdas: cssClass de Tabulator también pinta la cabecera.
                formatter: (cell) => {
                    const value = cell.getValue();
                    if (value == null || value === '') {
                        return '';
                    }
                    const el = document.createElement('span');
                    el.className = 'font-mono';
                    el.textContent = String(value);
                    return el;
                },
            },
            {
                title: t('por_defecto'),
                field: 'is_default',
                width: 120,
                hozAlign: 'center',
                headerHozAlign: 'center',
                formatter: (cell) => (cell.getValue() ? t('si') : ''),
            },
            {
                title: t('estado'),
                field: 'status',
                width: 120,
                formatter: (cell) => (cell.getValue() === 'active' ? t('activo') : t('inactivo')),
            },
        ],
        [i18n.language, t],
    );

    const rowActions = (): Array<RowAction<ProductPatternRow>> => [
        {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/products/patterns/${current.id}/edit`),
        },
        {
            id: 'delete',
            labelKey: 'eliminar',
            variant: 'danger',
            confirm: true,
            onClick: (current) => {
                router.delete(`/admin/products/patterns/${current.id}`, {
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
                optionKey: 'articulos_patrones',
                suboptionKey: 'dashboard',
                optionHref: '/admin/products/patterns',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'patron_nuevo',
                    icon: Plus,
                    onClick: () => router.visit('/admin/products/patterns/create'),
                },
            ]}
        >
            <ServerTable<ProductPatternRow>
                key={tableKey}
                endpoint="/admin/products/patterns/table"
                columns={columns}
                persistKey="catalog.product-patterns"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
