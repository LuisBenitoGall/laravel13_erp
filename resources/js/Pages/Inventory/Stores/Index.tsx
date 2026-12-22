import { router } from '@inertiajs/react';
import { Pencil, Plus, Star } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import AppLayout from '@/Layouts/AppLayout';
import { deleteJson, patchJson } from '@/lib/http';
import type { StoreRow, StoreType } from '@/types/inventory';

const TYPE_KEYS: Record<StoreType, string> = {
    regular: 'tipo_almacen_regular',
    incident: 'tipo_almacen_incident',
    internal_consumption: 'tipo_almacen_internal_consumption',
};

type StoreCan = {
    create?: boolean;
    update?: boolean;
    delete?: boolean;
};

type Props = {
    can?: StoreCan;
};

export default function Index({ can }: Props) {
    const { t, i18n } = useTranslation();
    const canCreate = can?.create ?? false;
    const canUpdate = can?.update ?? false;
    const canDelete = can?.delete ?? false;

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('tipo'),
                field: 'type',
                width: 180,
                headerFilterKind: 'select',
                headerFilterValues: {
                    regular: t('tipo_almacen_regular'),
                    incident: t('tipo_almacen_incident'),
                    internal_consumption: t('tipo_almacen_internal_consumption'),
                },
                formatter: (cell) => {
                    const value = cell.getValue() as StoreType | undefined;
                    return value ? t(TYPE_KEYS[value] ?? 'tipo') : '';
                },
            },
            {
                title: t('principal'),
                field: 'featured',
                width: 110,
                headerFilterKind: 'select',
                headerFilterValues: {
                    '1': t('si'),
                    '0': t('no'),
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
            {
                title: t('poblacion'),
                field: 'town_name',
                widthGrow: 1,
            },
            {
                title: t('creado'),
                field: 'created_at',
                width: 140,
                headerFilterKind: 'date',
                formatter: fmt.date(i18n.language),
            },
        ],
        [t, i18n.language],
    );

    const rowActions = (row: StoreRow): Array<RowAction<StoreRow> | false> => [
        canUpdate && {
            id: 'toggle-status',
            kind: 'toggle',
            labelKey: row.status === 'active' ? 'desactivar' : 'activar',
            checked: row.status === 'active',
            onToggle: async (_current, checked) => {
                const status = checked ? 'active' : 'inactive';
                const result = await patchJson<{ status: string; featured: boolean }>(
                    `/admin/stocks/stores/${row.id}/status`,
                    { status },
                );

                return {
                    status: result.status as StoreRow['status'],
                    featured: result.featured,
                };
            },
        },
        canUpdate &&
            (row.status === 'active' || row.featured) && {
                id: 'featured',
                icon: Star,
                iconClassName: row.featured ? 'fill-amber-300 text-amber-200' : undefined,
                labelKey: row.featured ? 'quitar_principal' : 'marcar_principal',
                onClick: async (current, ctx) => {
                    try {
                        const result = await patchJson<{ featured: boolean }>(
                            `/admin/stocks/stores/${current.id}/featured`,
                            { featured: !current.featured },
                        );

                        if (result.featured) {
                            await ctx.updateMatchingRows(
                                (candidate) =>
                                    candidate.id !== current.id &&
                                    candidate.type === current.type &&
                                    candidate.featured,
                                { featured: false },
                            );
                        }

                        await ctx.updateRow({ featured: result.featured });
                    } catch (error) {
                        toast.error(error instanceof Error ? error.message : String(error));
                    }
                },
            },
        canUpdate && {
            id: 'edit',
            icon: Pencil,
            labelKey: 'editar',
            onClick: (current) => router.visit(`/admin/stocks/stores/${current.id}/edit`),
        },
        canDelete && {
            id: 'delete',
            labelKey: 'eliminar',
            variant: 'danger',
            confirm: true,
            onClick: async (current, ctx) => {
                try {
                    await deleteJson(`/admin/stocks/stores/${current.id}`);
                    await ctx.removeRow();
                } catch (error) {
                    toast.error(error instanceof Error ? error.message : String(error));
                }
            },
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'almacenes',
                suboptionKey: 'dashboard',
                optionHref: '/admin/stocks/stores',
            }}
            showBack={false}
            actions={
                canCreate
                    ? [
                          {
                              type: 'button',
                              labelKey: 'almacen_nuevo',
                              icon: Plus,
                              onClick: () => router.visit('/admin/stocks/stores/create'),
                          },
                      ]
                    : []
            }
        >
            <ServerTable<StoreRow>
                endpoint="/admin/stocks/stores/table"
                columns={columns}
                persistKey="inventory.stores"
                exportable={false}
                rowActions={rowActions}
            />
        </AppLayout>
    );
}
