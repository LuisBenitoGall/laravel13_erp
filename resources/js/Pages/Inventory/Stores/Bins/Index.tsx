import { Expand, Layers, Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import RecordSummary from '@/Components/Records/RecordSummary';
import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import { fmt } from '@/Components/Table/formatters';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { isHttpJsonError, patchJson } from '@/lib/http';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { StoreBinRow, StoreRow, StoreZoneRow } from '@/types/inventory';

import StoreBinDialog from '../components/StoreBinDialog';
import StoreBinExpandDialog from '../components/StoreBinExpandDialog';
import StoreBinGenerateDialog from '../components/StoreBinGenerateDialog';

type Props = {
    store: StoreRow;
    zone: StoreZoneRow;
};

type DialogState = {
    session: number;
    open: boolean;
};

export default function Index({ store, zone }: Props) {
    const { t, i18n } = useTranslation();
    const [reloadNonce, setReloadNonce] = useState(0);
    const [dialog, setDialog] = useState<DialogState>({ session: 0, open: false });
    const [generateDialog, setGenerateDialog] = useState<DialogState>({ session: 0, open: false });
    const [expandDialog, setExpandDialog] = useState<DialogState>({ session: 0, open: false });

    const baseUrl = `/admin/stocks/stores/${store.id}/zones/${zone.id}/bins`;
    const editHref = `/admin/stocks/stores/${store.id}/edit?tab=zonas`;

    const refreshBins = useCallback(() => {
        setReloadNonce((value) => value + 1);
    }, []);

    const openCreate = useCallback(() => {
        setDialog((current) => ({ session: current.session + 1, open: true }));
    }, []);

    const openGenerate = useCallback(() => {
        setGenerateDialog((current) => ({ session: current.session + 1, open: true }));
    }, []);

    const openExpand = useCallback(() => {
        setExpandDialog((current) => ({ session: current.session + 1, open: true }));
    }, []);

    const summaryFields = useMemo(
        () => [
            { labelKey: 'almacen', value: store.name },
            { labelKey: 'zonas', value: `${zone.code} · ${zone.name}` },
            ...auditRecordSummaryFields({
                created_at: formatDate(zone.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(zone.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [store.name, zone.code, zone.name, zone.created_at, zone.updated_at, i18n.language],
    );

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('codigo'),
                field: 'code',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('cantidad'),
                field: 'quantity',
                width: 140,
                headerFilterKind: 'number',
                formatter: fmt.number(3),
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
                title: t('creado'),
                field: 'created_at',
                width: 140,
                headerFilterKind: 'date',
                formatter: fmt.date(i18n.language),
            },
        ],
        [i18n.language, t],
    );

    const rowActions = useCallback(
        (row: StoreBinRow): Array<RowAction<StoreBinRow> | false> => [
            {
                id: 'toggle-status',
                kind: 'toggle',
                labelKey: row.status === 'active' ? 'desactivar' : 'activar',
                checked: row.status === 'active',
                onToggle: async (_current, checked) => {
                    const status = checked ? 'active' : 'inactive';

                    try {
                        const result = await patchJson<{ status: string }>(
                            `${baseUrl}/${row.id}/status`,
                            { status },
                        );

                        return {
                            status: result.status as StoreBinRow['status'],
                        };
                    } catch (error) {
                        toast.error(
                            isHttpJsonError(error)
                                ? error.message
                                : error instanceof Error
                                  ? error.message
                                  : String(error),
                        );
                        throw error;
                    }
                },
            },
        ],
        [baseUrl],
    );

    const actions: ViewAction[] = [
        {
            type: 'button',
            labelKey: 'anadir_hueco',
            icon: Plus,
            onClick: openCreate,
        },
        {
            type: 'button',
            labelKey: 'generar_huecos',
            icon: Layers,
            onClick: openGenerate,
        },
        {
            type: 'button',
            labelKey: 'ampliar_huecos',
            icon: Expand,
            onClick: openExpand,
        },
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'almacenes',
                suboptionKey: 'huecos',
                optionHref: '/admin/stocks/stores',
            }}
            backHref={editHref}
            actions={actions}
        >
            <RecordSummary
                titleKey="huecos_zona"
                titleParams={{ code: zone.code, name: zone.name }}
                fields={summaryFields}
            />

            <ServerTable<StoreBinRow>
                endpoint={`${baseUrl}/table`}
                columns={columns}
                persistKey={`inventory.stores.${store.id}.zones.${zone.id}.bins`}
                exportable={false}
                rowActions={rowActions}
                actionsColumnSlots={1}
                reloadNonce={reloadNonce}
            />

            {dialog.session > 0 ? (
                <StoreBinDialog
                    key={dialog.session}
                    baseUrl={baseUrl}
                    zone={zone}
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                    onSaved={refreshBins}
                />
            ) : null}

            {generateDialog.session > 0 ? (
                <StoreBinGenerateDialog
                    key={generateDialog.session}
                    baseUrl={baseUrl}
                    zone={zone}
                    open={generateDialog.open}
                    onOpenChange={(open) => setGenerateDialog((current) => ({ ...current, open }))}
                    onSaved={refreshBins}
                />
            ) : null}

            {expandDialog.session > 0 ? (
                <StoreBinExpandDialog
                    key={expandDialog.session}
                    baseUrl={baseUrl}
                    zone={zone}
                    open={expandDialog.open}
                    onOpenChange={(open) => setExpandDialog((current) => ({ ...current, open }))}
                    onSaved={refreshBins}
                />
            ) : null}
        </AppLayout>
    );
}
