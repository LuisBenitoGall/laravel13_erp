import { router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ProductQuickViewPanel, {
    type ProductQuickViewPayload,
} from '@/Components/Catalog/ProductQuickViewPanel';
import { Field, Input, MultiSelect } from '@/Components/Form';
import AdvancedSearchModal from '@/Components/Table/AdvancedSearchModal';
import ServerTable, {
    type ColumnDef,
    type MassAction,
    type RowAction,
} from '@/Components/Table/ServerTable';
import type { TableFilter } from '@/Components/Table/tableFilters';
import { nameQuickViewFormatter } from '@/Components/Users/nameQuickViewFormatter';
import AppLayout from '@/Layouts/AppLayout';
import { capitalizeLabel } from '@/lib/capitalizeLabel';
import { getJson, patchJson } from '@/lib/http';
import type { ClassificationOption, ProductRow } from '@/types/catalog';

type Props = {
    family_options: ClassificationOption[];
    category_options: ClassificationOption[];
    tag_options: ClassificationOption[];
};

function upsertFilter(
    filters: TableFilter[],
    field: string,
    type: string,
    value: string | string[],
): TableFilter[] {
    const without = filters.filter((f) => f.field !== field);
    if (value === '' || (Array.isArray(value) && value.length === 0)) {
        return without;
    }

    return [...without, { field, type, value }];
}

function filterValue(filters: TableFilter[], field: string): string {
    const found = filters.find((f) => f.field === field);
    if (found?.value == null || found.value === '') {
        return '';
    }

    if (Array.isArray(found.value)) {
        return found.value.length > 0 ? String(found.value[0]) : '';
    }

    return String(found.value);
}

/** Hidrata presets/eq escalares a array de 1 para MultiSelect. */
function filterValues(filters: TableFilter[], field: string): string[] {
    const found = filters.find((f) => f.field === field);
    if (found?.value == null || found.value === '') {
        return [];
    }

    if (Array.isArray(found.value)) {
        return found.value.map(String);
    }

    return [String(found.value)];
}

function lookupLabels(options: ClassificationOption[], value: unknown): string {
    const ids = Array.isArray(value) ? value.map(String) : [String(value)];

    return ids
        .map((id) => {
            const label = options.find((option) => option.value === id)?.label ?? id;

            return capitalizeLabel(label);
        })
        .join(', ');
}

export default function Index({
    family_options = [],
    category_options = [],
    tag_options = [],
}: Props) {
    const { t } = useTranslation();
    const [tableKey, setTableKey] = useState(0);
    const [advancedOpen, setAdvancedOpen] = useState(false);
    const [advancedFilters, setAdvancedFilters] = useState<TableFilter[] | undefined>(
        undefined,
    );
    const [quickProductId, setQuickProductId] = useState<number | null>(null);
    const [quickPayload, setQuickPayload] = useState<ProductQuickViewPayload | null>(null);
    const [quickLoading, setQuickLoading] = useState(false);

    useEffect(() => {
        if (quickProductId === null) {
            setQuickPayload(null);
            setQuickLoading(false);

            return;
        }

        const controller = new AbortController();
        setQuickLoading(true);

        void getJson<ProductQuickViewPayload>(`/admin/products/${quickProductId}/quick`, {
            signal: controller.signal,
        })
            .then((data) => {
                setQuickPayload(data);
            })
            .catch((error: unknown) => {
                if (controller.signal.aborted) {
                    return;
                }
                setQuickPayload(null);
                toast.error(t('error_carga'));
                console.error(error);
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setQuickLoading(false);
                }
            });

        return () => {
            controller.abort();
        };
    }, [quickProductId, t]);

    const typeOptions = useMemo(
        () => [
            { value: 'physical', label: t('producto_fisico') },
            { value: 'service', label: t('servicio') },
        ],
        [t],
    );

    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('referencia'),
                field: 'ref',
                width: 150,
                headerFilterKind: 'string',
                cssClass: 'font-mono',
            },
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
                formatter: (cell) =>
                    nameQuickViewFormatter(cell, {
                        detailLabel: t('ver_detalle'),
                        onQuickView: setQuickProductId,
                    }),
            },
            {
                title: t('tipo'),
                field: 'type',
                width: 140,
                formatter: (cell) => {
                    const value = cell.getValue();

                    return value === 'service' ? t('servicio') : t('producto_fisico');
                },
            },
            {
                title: t('estado'),
                field: 'status',
                width: 120,
                formatter: (cell) => (cell.getValue() === 'active' ? t('activo') : t('inactivo')),
            },
        ],
        [t],
    );

    const advancedFilterChips = useMemo(
        () => ({
            name: { label: t('nombre') },
            type: {
                label: t('tipo'),
                formatValue: (value: unknown) => lookupLabels(typeOptions, value),
            },
            status: {
                label: t('estado'),
                formatValue: (value: unknown) => lookupLabels(statusOptions, value),
            },
            family_id: {
                label: t('familia'),
                formatValue: (value: unknown) => lookupLabels(family_options, value),
            },
            category_id: {
                label: t('categorias'),
                formatValue: (value: unknown) => lookupLabels(category_options, value),
            },
            tag_id: {
                label: t('etiquetas'),
                formatValue: (value: unknown) => lookupLabels(tag_options, value),
            },
        }),
        [t, typeOptions, statusOptions, family_options, category_options, tag_options],
    );

    const refreshTable = useCallback((): void => {
        setTableKey((key) => key + 1);
    }, []);

    const toastFirstError = useCallback((errors: Record<string, string>): void => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    // useCallback: identidad estable. Si rowActions se recrea al abrir el panel,
    // ServerTable destruye/recrea Tabulator y recarga /table (no deseado).
    const rowActions = useCallback(
        (row: ProductRow): Array<RowAction<ProductRow>> => [
            {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_row, checked) => {
                    const status = checked ? 'active' : 'inactive';
                    const result = await patchJson<{ status: string }>(
                        `/admin/products/${row.id}/status`,
                        { status },
                    );

                    return { status: result.status as ProductRow['status'] };
                },
            },
            {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: () => {
                    router.visit(`/admin/products/${row.id}/edit`);
                },
            },
            {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: true,
                onClick: (current) => {
                    router.delete(`/admin/products/${current.id}`, {
                        preserveScroll: true,
                        onSuccess: refreshTable,
                        onError: toastFirstError,
                    });
                },
            },
        ],
        [refreshTable, toastFirstError],
    );

    const massActions = useMemo<MassAction<ProductRow>[]>(
        () => [
            {
                id: 'activate',
                labelKey: 'activar',
                onAction: (rows) => {
                    router.post(
                        '/admin/products/bulk-status',
                        {
                            ids: rows.map((row) => row.id),
                            status: 'active',
                        },
                        {
                            preserveScroll: true,
                            onSuccess: refreshTable,
                            onError: toastFirstError,
                        },
                    );
                },
            },
            {
                id: 'deactivate',
                labelKey: 'desactivar',
                onAction: (rows) => {
                    router.post(
                        '/admin/products/bulk-status',
                        {
                            ids: rows.map((row) => row.id),
                            status: 'inactive',
                        },
                        {
                            preserveScroll: true,
                            onSuccess: refreshTable,
                            onError: toastFirstError,
                        },
                    );
                },
            },
            {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: { titleKey: 'confirmar_eliminar_productos_masivo' },
                onAction: (rows) => {
                    router.post(
                        '/admin/products/bulk-delete',
                        {
                            ids: rows.map((row) => row.id),
                        },
                        {
                            preserveScroll: true,
                            onSuccess: refreshTable,
                            onError: toastFirstError,
                        },
                    );
                },
            },
        ],
        [refreshTable, toastFirstError],
    );

    const editHref =
        quickPayload?.can_edit && quickProductId !== null
            ? `/admin/products/${quickProductId}/edit`
            : null;

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'catalogo',
                suboptionKey: 'dashboard',
                optionHref: '/admin/products',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'producto_nuevo',
                    icon: Plus,
                    onClick: () => router.visit('/admin/products/create'),
                },
            ]}
        >
            <ServerTable<ProductRow>
                key={tableKey}
                endpoint="/admin/products/table"
                columns={columns}
                persistKey="catalog.products"
                exportable={false}
                rowActions={rowActions}
                massActions={massActions}
                advancedFilterMode="merge"
                advancedFilters={advancedFilters}
                advancedFilterChips={advancedFilterChips}
                onAdvancedFiltersChange={setAdvancedFilters}
                onOpenAdvancedSearch={() => setAdvancedOpen(true)}
            />

            <ProductQuickViewPanel
                open={quickProductId !== null}
                onClose={() => {
                    setQuickProductId(null);
                }}
                loading={quickLoading}
                payload={quickPayload}
                editHref={editHref}
            />

            <AdvancedSearchModal
                open={advancedOpen}
                onOpenChange={setAdvancedOpen}
                tableKey="catalog.products"
                seedFilters={advancedFilters}
                onApply={(filters) => setAdvancedFilters(filters)}
                onClear={() => setAdvancedFilters(undefined)}
                fields={({ filters, setFilters }) => (
                    <div className="grid gap-3">
                        <Field label={t('nombre')} htmlFor="adv-product-name" fieldKey="name">
                            <Input
                                id="adv-product-name"
                                value={filterValue(filters, 'name')}
                                maxLength={255}
                                onChange={(e) =>
                                    setFilters(
                                        upsertFilter(filters, 'name', 'like', e.target.value),
                                    )
                                }
                            />
                        </Field>
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <Field label={t('tipo')} htmlFor="adv-product-type" fieldKey="type">
                                <MultiSelect
                                    id="adv-product-type"
                                    options={typeOptions}
                                    value={filterValues(filters, 'type')}
                                    onChange={(ids) =>
                                        setFilters(upsertFilter(filters, 'type', 'in', ids))
                                    }
                                    placeholder={t('elegir')}
                                    searchPlaceholder={t('buscar')}
                                    emptyLabel={t('sin_datos')}
                                />
                            </Field>
                            <Field
                                label={t('estado')}
                                htmlFor="adv-product-status"
                                fieldKey="status"
                            >
                                <MultiSelect
                                    id="adv-product-status"
                                    options={statusOptions}
                                    value={filterValues(filters, 'status')}
                                    onChange={(ids) =>
                                        setFilters(upsertFilter(filters, 'status', 'in', ids))
                                    }
                                    placeholder={t('elegir')}
                                    searchPlaceholder={t('buscar')}
                                    emptyLabel={t('sin_datos')}
                                />
                            </Field>
                        </div>
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <Field
                                label={t('familia')}
                                htmlFor="adv-product-family"
                                fieldKey="family_id"
                            >
                                <MultiSelect
                                    id="adv-product-family"
                                    options={family_options}
                                    value={filterValues(filters, 'family_id')}
                                    onChange={(ids) =>
                                        setFilters(upsertFilter(filters, 'family_id', 'in', ids))
                                    }
                                    placeholder={t('elegir')}
                                    searchPlaceholder={t('buscar')}
                                    emptyLabel={t('sin_datos')}
                                />
                            </Field>
                            <Field
                                label={t('categorias')}
                                htmlFor="adv-product-category"
                                fieldKey="category_id"
                            >
                                <MultiSelect
                                    id="adv-product-category"
                                    options={category_options}
                                    value={filterValues(filters, 'category_id')}
                                    onChange={(ids) =>
                                        setFilters(upsertFilter(filters, 'category_id', 'in', ids))
                                    }
                                    placeholder={t('elegir')}
                                    searchPlaceholder={t('buscar')}
                                    emptyLabel={t('sin_datos')}
                                />
                            </Field>
                        </div>
                        <Field
                            label={t('etiquetas')}
                            htmlFor="adv-product-tag"
                            fieldKey="tag_id"
                        >
                            <MultiSelect
                                id="adv-product-tag"
                                options={tag_options}
                                value={filterValues(filters, 'tag_id')}
                                onChange={(ids) =>
                                    setFilters(upsertFilter(filters, 'tag_id', 'in', ids))
                                }
                                placeholder={t('elegir')}
                                searchPlaceholder={t('buscar')}
                                emptyLabel={t('sin_datos')}
                            />
                        </Field>
                    </div>
                )}
            />
        </AppLayout>
    );
}
