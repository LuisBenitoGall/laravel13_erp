import { usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { GeoOption, StoreRow, StoreZoneRow } from '@/types/inventory';

import StoreForm from './components/StoreForm';
import StoreStockPanel from './components/StoreStockPanel';
import StoreZoneDialog from './components/StoreZoneDialog';
import StoreZonesPanel from './components/StoreZonesPanel';

type Props = {
    store: StoreRow;
    countries: GeoOption[];
};

type ZoneDialogState = {
    session: number;
    open: boolean;
    zone: StoreZoneRow | null;
};

const STORE_EDIT_TABS = ['general', 'zonas', 'existencias'] as const;

type StoreEditTabId = (typeof STORE_EDIT_TABS)[number];

function tabFromPageUrl(url: string): StoreEditTabId {
    const query = url.includes('?') ? url.slice(url.indexOf('?')) : '';
    const value = new URLSearchParams(query).get('tab');

    return STORE_EDIT_TABS.includes(value as StoreEditTabId) ? (value as StoreEditTabId) : 'general';
}

export default function Edit({ store: initialStore, countries }: Props) {
    const { i18n } = useTranslation();
    const page = usePage();
    const urlTab = tabFromPageUrl(page.url);
    const [store, setStore] = useState(initialStore);
    const [reloadNonce, setReloadNonce] = useState(0);
    const [tab, setTab] = useState<StoreEditTabId>(urlTab);
    const [prevPageUrl, setPrevPageUrl] = useState(page.url);
    const [dialog, setDialog] = useState<ZoneDialogState>({
        session: 0,
        open: false,
        zone: null,
    });

    if (page.url !== prevPageUrl) {
        setPrevPageUrl(page.url);
        setTab(urlTab);
    }

    const summaryFields = useMemo(
        () =>
            auditRecordSummaryFields({
                created_at: formatDate(store.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(store.updated_at ?? null, i18n.language) || undefined,
            }),
        [store.created_at, store.updated_at, i18n.language],
    );

    const refreshZones = useCallback(() => {
        setReloadNonce((value) => value + 1);
    }, []);

    const openZoneDialog = useCallback((zone: StoreZoneRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, zone }));
    }, []);

    function selectTab(next: string) {
        const nextTab = STORE_EDIT_TABS.includes(next as StoreEditTabId)
            ? (next as StoreEditTabId)
            : 'general';
        setTab(nextTab);
        const basePath = `/admin/stocks/stores/${store.id}/edit`;
        const href = nextTab === 'general' ? basePath : `${basePath}?tab=${nextTab}`;
        window.history.replaceState(window.history.state, '', href);
    }

    const actions: ViewAction[] = store.has_map
        ? [
              {
                  type: 'button',
                  labelKey: 'anadir_zona',
                  icon: Plus,
                  onClick: () => openZoneDialog(null),
              },
          ]
        : [];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'almacenes',
                suboptionKey: 'editar',
                optionHref: '/admin/stocks/stores',
            }}
            backHref="/admin/stocks/stores"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_almacen"
                        titleParams={{ name: store.name }}
                        fields={summaryFields}
                    />
                }
                activeTab={tab}
                onTabChange={selectTab}
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <StoreForm
                                mode="edit"
                                method="put"
                                submitUrl={`/admin/stocks/stores/${store.id}`}
                                countries={countries}
                                initial={store}
                            />
                        ),
                    },
                    {
                        id: 'zonas',
                        labelKey: 'zonas',
                        panel: (
                            <StoreZonesPanel
                                store={store}
                                reloadNonce={reloadNonce}
                                onEdit={openZoneDialog}
                                onMapEnabled={(hasMap) =>
                                    setStore((current) => ({ ...current, has_map: hasMap }))
                                }
                            />
                        ),
                    },
                    {
                        id: 'existencias',
                        labelKey: 'existencias',
                        panel: <StoreStockPanel store={store} />,
                    },
                ]}
            />

            {dialog.session > 0 ? (
                <StoreZoneDialog
                    key={dialog.session}
                    baseUrl={`/admin/stocks/stores/${store.id}/zones`}
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                    zone={dialog.zone}
                    onSaved={refreshZones}
                />
            ) : null}
        </AppLayout>
    );
}
