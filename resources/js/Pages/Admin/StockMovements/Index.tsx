import { useForm } from '@inertiajs/react';
import type { CellComponent } from 'tabulator-tables';
import { Pencil, Plus } from 'lucide-react';
import { FormEvent, useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Field, FormHelpScope, Input, Select } from '@/Components/Form';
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
import { deleteJson, patchJson } from '@/lib/http';
import type { StockMovementRow } from '@/types/admin';

type StockMovementFormState = {
    acronym: string;
    name: string;
    sign: string;
    status: string;
};

const emptyForm = (): StockMovementFormState => ({
    acronym: '',
    name: '',
    sign: 's',
    status: 'active',
});

export default function Index() {
    const { t } = useTranslation();
    const [reloadNonce, setReloadNonce] = useState(0);
    const [createOpen, setCreateOpen] = useState(false);
    const [editing, setEditing] = useState<StockMovementRow | null>(null);

    const createForm = useForm(emptyForm());
    const editForm = useForm({
        name: '',
        status: 'active',
    });

    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    const signOptions = useMemo(
        () => [
            { value: 's', label: t('suma') },
            { value: 'r', label: t('resta') },
            { value: 'x', label: t('traspaso') },
            { value: 'y', label: t('devolucion_interna') },
        ],
        [t],
    );

    const signLabel = useCallback(
        (sign: string): string => {
            const match = signOptions.find((option) => option.value === sign);

            return match?.label ?? sign;
        },
        [signOptions],
    );

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('acronimo'),
                field: 'acronym',
                width: 120,
                headerFilterKind: 'string',
            },
            {
                title: t('nombre'),
                field: 'name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('signo'),
                field: 'sign',
                width: 160,
                headerFilterKind: 'string',
                formatter: (cell: CellComponent) => signLabel(String(cell.getValue() ?? '')),
            },
        ],
        [signLabel, t],
    );

    // R-FE-10: alta/edición recargan datos in situ; no remontar ServerTable.
    const refreshTable = useCallback(() => {
        setReloadNonce((value) => value + 1);
    }, []);

    const openCreate = useCallback(() => {
        createForm.setData(emptyForm());
        createForm.clearErrors();
        setCreateOpen(true);
        // createForm identity is stable enough for open handlers; omit from deps.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const openEdit = useCallback((row: StockMovementRow) => {
        editForm.setData({
            name: row.name,
            status: row.status,
        });
        editForm.clearErrors();
        setEditing(row);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    function submitCreate(event: FormEvent) {
        event.preventDefault();
        createForm.post('/admin/settings/stock-movements', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                refreshTable();
            },
        });
    }

    function submitEdit(event: FormEvent) {
        event.preventDefault();
        if (!editing) {
            return;
        }

        editForm.put(`/admin/settings/stock-movements/${editing.id}`, {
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
        (row: StockMovementRow): Array<RowAction<StockMovementRow>> => [
            {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_row, checked) => {
                    const status = checked ? 'active' : 'inactive';
                    await patchJson<{ status: string }>(
                        `/admin/settings/stock-movements/${row.id}/status`,
                        { status },
                    );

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
                onClick: async (current, ctx) => {
                    try {
                        await deleteJson(`/admin/settings/stock-movements/${current.id}`);
                        await ctx.removeRow();
                    } catch (error) {
                        toast.error(error instanceof Error ? error.message : String(error));
                    }
                },
            },
        ],
        [openEdit],
    );

    const actions = useMemo(
        () => [
            {
                type: 'button' as const,
                labelKey: 'nuevo_tipo_de_movimiento',
                icon: Plus,
                onClick: openCreate,
            },
        ],
        [openCreate],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'tipos_de_movimiento',
                suboptionKey: 'dashboard',
                optionHref: '/admin/settings/stock-movements',
            }}
            showBack={false}
            actions={actions}
        >
            <ServerTable<StockMovementRow>
                endpoint="/admin/settings/stock-movements/table"
                columns={columns}
                persistKey="admin.stock-movements"
                exportable={false}
                rowActions={rowActions}
                reloadNonce={reloadNonce}
            />

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('nuevo_tipo_de_movimiento')}</DialogTitle>
                    </DialogHeader>
                    <FormHelpScope value="stock-movements">
                        <form onSubmit={submitCreate} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <Field
                                    label={t('acronimo')}
                                    htmlFor="stock-movement-create-acronym"
                                    fieldKey="acronym"
                                    error={createForm.errors.acronym}
                                    required
                                >
                                    <Input
                                        id="stock-movement-create-acronym"
                                        value={createForm.data.acronym}
                                        maxLength={8}
                                        onChange={(event) =>
                                            createForm.setData('acronym', event.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label={t('signo')}
                                    htmlFor="stock-movement-create-sign"
                                    fieldKey="sign"
                                    error={createForm.errors.sign}
                                    required
                                >
                                    <Select
                                        id="stock-movement-create-sign"
                                        value={createForm.data.sign}
                                        options={signOptions}
                                        onChange={(value) => createForm.setData('sign', value)}
                                    />
                                </Field>
                            </div>
                            <Field
                                label={t('nombre')}
                                htmlFor="stock-movement-create-name"
                                fieldKey="name"
                                error={createForm.errors.name}
                                required
                            >
                                <Input
                                    id="stock-movement-create-name"
                                    value={createForm.data.name}
                                    onChange={(event) => createForm.setData('name', event.target.value)}
                                />
                            </Field>
                            <Field
                                label={t('estado')}
                                htmlFor="stock-movement-create-status"
                                fieldKey="status"
                                error={createForm.errors.status}
                                required
                            >
                                <Select
                                    id="stock-movement-create-status"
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
                    </FormHelpScope>
                </DialogContent>
            </Dialog>

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('editar_tipo_de_movimiento')}</DialogTitle>
                    </DialogHeader>
                    <FormHelpScope value="stock-movements">
                        <form onSubmit={submitEdit} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <Field
                                    label={t('acronimo')}
                                    htmlFor="stock-movement-edit-acronym"
                                    fieldKey="acronym"
                                >
                                    <Input
                                        id="stock-movement-edit-acronym"
                                        value={editing?.acronym ?? ''}
                                        maxLength={8}
                                        readOnly
                                        disabled
                                    />
                                </Field>
                                <Field
                                    label={t('signo')}
                                    htmlFor="stock-movement-edit-sign"
                                    fieldKey="sign"
                                >
                                    <Input
                                        id="stock-movement-edit-sign"
                                        value={editing ? signLabel(editing.sign) : ''}
                                        readOnly
                                        disabled
                                    />
                                </Field>
                            </div>
                            <Field
                                label={t('nombre')}
                                htmlFor="stock-movement-edit-name"
                                fieldKey="name"
                                error={editForm.errors.name}
                                required
                            >
                                <Input
                                    id="stock-movement-edit-name"
                                    value={editForm.data.name}
                                    onChange={(event) => editForm.setData('name', event.target.value)}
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
                    </FormHelpScope>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
