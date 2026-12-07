import { router, useForm } from '@inertiajs/react';
import type { CellComponent } from 'tabulator-tables';
import { Pencil, Plus, Star } from 'lucide-react';
import { FormEvent, useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Field, Input, Select } from '@/Components/Form';
import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import AppLayout from '@/Layouts/AppLayout';
import { capitalizeLabel } from '@/lib/capitalizeLabel';
import { patchJson } from '@/lib/http';
import type { UnitRow } from '@/types/admin';

type UnitFormState = {
    name: string;
    symbol: string;
    status: string;
};

type ActiveUnitOption = {
    id: number;
    name: string;
    symbol: string | null;
};

type Props = {
    default_unit_id: number | null;
    active_unit_options: ActiveUnitOption[];
    can: {
        set_default: boolean;
    };
};

const emptyForm = (): UnitFormState => ({
    name: '',
    symbol: '',
    status: 'active',
});

function optionLabel(unit: ActiveUnitOption): string {
    const name = capitalizeLabel(unit.name);
    if (unit.symbol) {
        return `${unit.symbol} — ${name}`;
    }

    return name;
}

function defaultStarCell(cell: CellComponent): HTMLElement | string {
    if (!cell.getValue()) {
        return '';
    }

    const wrap = document.createElement('span');
    wrap.className = 'inline-flex w-full items-center justify-center text-amber-500';
    wrap.innerHTML =
        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';

    return wrap;
}

export default function Index({
    default_unit_id = null,
    active_unit_options = [],
    can,
}: Props) {
    const { t } = useTranslation();
    const [tableKey, setTableKey] = useState(0);
    const [createOpen, setCreateOpen] = useState(false);
    const [defaultOpen, setDefaultOpen] = useState(false);
    const [editing, setEditing] = useState<UnitRow | null>(null);

    const createForm = useForm(emptyForm());
    const editForm = useForm(emptyForm());
    const defaultForm = useForm<{ unit_id: string }>({
        unit_id: default_unit_id ? String(default_unit_id) : '',
    });

    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    const defaultOptions = useMemo(
        () =>
            active_unit_options.map((unit) => ({
                value: String(unit.id),
                label: optionLabel(unit),
            })),
        [active_unit_options],
    );

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('simbolo'),
                field: 'symbol',
                width: 120,
                headerFilterKind: 'string',
            },
            {
                title: t('por_defecto'),
                field: 'is_default',
                width: 110,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerSort: false,
                formatter: defaultStarCell,
                vertAlign: 'middle',
            },
        ],
        [t],
    );

    const refreshTable = useCallback(() => {
        setTableKey((key) => key + 1);
    }, []);

    const toastFirstError = useCallback((errors: Record<string, string>) => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    const openCreate = useCallback(() => {
        createForm.setData(emptyForm());
        createForm.clearErrors();
        setCreateOpen(true);
        // createForm identity is stable enough for open handlers; omit from deps.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const openDefault = useCallback(() => {
        defaultForm.setData({
            unit_id: default_unit_id ? String(default_unit_id) : '',
        });
        defaultForm.clearErrors();
        setDefaultOpen(true);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [default_unit_id]);

    const openEdit = useCallback((row: UnitRow) => {
        editForm.setData({
            name: row.name,
            symbol: row.symbol ?? '',
            status: row.status,
        });
        editForm.clearErrors();
        setEditing(row);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    function submitCreate(event: FormEvent) {
        event.preventDefault();
        createForm.post('/admin/settings/units', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                refreshTable();
            },
        });
    }

    function submitDefault(event: FormEvent) {
        event.preventDefault();
        defaultForm.put('/admin/settings/units/default', {
            preserveScroll: true,
            onSuccess: () => {
                setDefaultOpen(false);
                refreshTable();
            },
        });
    }

    function submitEdit(event: FormEvent) {
        event.preventDefault();
        if (!editing) {
            return;
        }

        editForm.put(`/admin/settings/units/${editing.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(null);
                refreshTable();
            },
        });
    }

    // useCallback: identidad estable. Si rowActions se recrea al abrir el modal,
    // ServerTable destruye/recrea Tabulator y recarga /table (no deseado).
    const rowActions = useCallback(
        (row: UnitRow): Array<RowAction<UnitRow>> => [
            {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_row, checked) => {
                    const status = checked ? 'active' : 'inactive';
                    await patchJson<{ status: string }>(`/admin/settings/units/${row.id}/status`, {
                        status,
                    });

                    return { status };
                },
            },
            {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: () => openEdit(row),
            },
            {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: true,
                onClick: (current) => {
                    router.delete(`/admin/settings/units/${current.id}`, {
                        preserveScroll: true,
                        onSuccess: refreshTable,
                        onError: toastFirstError,
                    });
                },
            },
        ],
        [openEdit, refreshTable, toastFirstError],
    );

    const actions = useMemo(
        () => [
            {
                type: 'button' as const,
                labelKey: 'nueva_unidad',
                icon: Plus,
                onClick: openCreate,
            },
            ...(can.set_default
                ? [
                      {
                          type: 'button' as const,
                          labelKey: 'unidad_por_defecto',
                          icon: Star,
                          onClick: openDefault,
                      },
                  ]
                : []),
        ],
        [can.set_default, openCreate, openDefault],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'unidades',
                suboptionKey: 'dashboard',
                optionHref: '/admin/settings/units',
            }}
            showBack={false}
            actions={actions}
        >
            <ServerTable<UnitRow>
                key={tableKey}
                endpoint="/admin/settings/units/table"
                columns={columns}
                persistKey="admin.units"
                exportable={false}
                rowActions={rowActions}
            />

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('nueva_unidad')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <Field
                            label={t('nombre')}
                            htmlFor="unit-create-name"
                            fieldKey="name"
                            error={createForm.errors.name}
                            required
                        >
                            <Input
                                id="unit-create-name"
                                value={createForm.data.name}
                                onChange={(event) => createForm.setData('name', event.target.value)}
                            />
                        </Field>
                        <Field
                            label={t('simbolo')}
                            htmlFor="unit-create-symbol"
                            fieldKey="symbol"
                            error={createForm.errors.symbol}
                        >
                            <Input
                                id="unit-create-symbol"
                                value={createForm.data.symbol}
                                maxLength={4}
                                onChange={(event) =>
                                    createForm.setData('symbol', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label={t('estado')}
                            htmlFor="unit-create-status"
                            fieldKey="status"
                            error={createForm.errors.status}
                            required
                        >
                            <Select
                                id="unit-create-status"
                                value={createForm.data.status}
                                options={statusOptions}
                                onChange={(value) => createForm.setData('status', value)}
                            />
                        </Field>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setCreateOpen(false)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button type="submit" disabled={createForm.processing}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={defaultOpen} onOpenChange={setDefaultOpen}>
                <DialogContent data-testid="units-default-dialog">
                    <DialogHeader>
                        <DialogTitle>{t('unidad_por_defecto')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitDefault} className="space-y-4">
                        <p className="text-sm text-slate-600">{t('unidad_por_defecto_ayuda')}</p>
                        <Field
                            label={t('unidad_por_defecto')}
                            htmlFor="unit-default-select"
                            fieldKey="unit_id"
                            error={defaultForm.errors.unit_id}
                            required
                        >
                            <Select
                                id="unit-default-select"
                                value={defaultForm.data.unit_id || null}
                                options={defaultOptions}
                                placeholder={t('elegir')}
                                onChange={(value) => defaultForm.setData('unit_id', value)}
                            />
                        </Field>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setDefaultOpen(false)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    defaultForm.processing ||
                                    !defaultForm.data.unit_id ||
                                    defaultOptions.length === 0
                                }
                            >
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('editar_unidad')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-4">
                        <Field
                            label={t('nombre')}
                            htmlFor="unit-edit-name"
                            fieldKey="name"
                            error={editForm.errors.name}
                            required
                        >
                            <Input
                                id="unit-edit-name"
                                value={editForm.data.name}
                                onChange={(event) => editForm.setData('name', event.target.value)}
                            />
                        </Field>
                        <Field
                            label={t('simbolo')}
                            htmlFor="unit-edit-symbol"
                            fieldKey="symbol"
                            error={editForm.errors.symbol}
                        >
                            <Input
                                id="unit-edit-symbol"
                                value={editForm.data.symbol}
                                maxLength={4}
                                onChange={(event) =>
                                    editForm.setData('symbol', event.target.value)
                                }
                            />
                        </Field>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setEditing(null)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button type="submit" disabled={editForm.processing}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
