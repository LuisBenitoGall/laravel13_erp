import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { SelectOption } from '@/Components/Form';
import type {
    WorksiteLocationRow,
    WorksiteProviderTariffRow,
    WorksiteRow,
} from '@/types/admin';

import WorksiteForm from './components/WorksiteForm';
import WorksiteLocationDialog from './components/WorksiteLocationDialog';
import WorksiteLocationsPanel from './components/WorksiteLocationsPanel';
import WorksiteTariffsPanel from './components/WorksiteTariffsPanel';

type Props = {
    worksite: WorksiteRow;
    location_default_featured: boolean;
    assigned_tariffs?: WorksiteProviderTariffRow[];
    tariff_options?: SelectOption[];
    can: { delete: boolean; manage_tariffs: boolean };
};

type LocationDialogState = {
    /** Remonta el modal en cada apertura para reiniciar form y cascada geo. */
    session: number;
    open: boolean;
    location: WorksiteLocationRow | null;
};

export default function Edit({
    worksite,
    location_default_featured,
    assigned_tariffs = [],
    tariff_options = [],
    can,
}: Props) {
    const { i18n } = useTranslation();
    const [tableKey, setTableKey] = useState(0);
    const [dialog, setDialog] = useState<LocationDialogState>({
        session: 0,
        open: false,
        location: null,
    });

    const summaryFields = useMemo(
        () =>
            auditRecordSummaryFields({
                created_at: formatDate(worksite.created_at ?? null, i18n.language) || undefined,
                created_by: worksite.created_by_name ?? undefined,
                updated_at: formatDate(worksite.updated_at ?? null, i18n.language) || undefined,
                updated_by: worksite.updated_by_name ?? undefined,
            }),
        [
            worksite.created_at,
            worksite.created_by_name,
            worksite.updated_at,
            worksite.updated_by_name,
            i18n.language,
        ],
    );

    const refreshLocations = useCallback(() => {
        setTableKey((key) => key + 1);
    }, []);

    const openLocationDialog = useCallback((location: WorksiteLocationRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, location }));
    }, []);

    const actions: ViewAction[] = [
        {
            type: 'button',
            labelKey: 'anadir_direccion',
            icon: Plus,
            onClick: () => openLocationDialog(null),
        },
        ...(can.delete
            ? [
                  {
                      type: 'delete' as const,
                      onConfirm: () => {
                          router.delete(`/admin/companies/worksites/${worksite.id}`);
                      },
                  },
              ]
            : []),
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'centros_de_coste',
                suboptionKey: 'editar',
                optionHref: '/admin/companies/worksites',
            }}
            backHref="/admin/companies/worksites"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_centro_coste"
                        titleParams={{ name: worksite.name }}
                        fields={summaryFields}
                    />
                }
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <WorksiteForm
                                mode="edit"
                                method="put"
                                submitUrl={`/admin/companies/worksites/${worksite.id}`}
                                initial={{
                                    name: worksite.name,
                                    billing_center: worksite.billing_center,
                                    status: worksite.status,
                                }}
                            />
                        ),
                    },
                    {
                        id: 'tariffs',
                        labelKey: 'tarifas',
                        panel: (
                            <WorksiteTariffsPanel
                                baseUrl={`/admin/companies/worksites/${worksite.id}/tariffs`}
                                canManage={can.manage_tariffs}
                                assignedTariffs={assigned_tariffs}
                                tariffOptions={tariff_options}
                            />
                        ),
                    },
                    {
                        id: 'addresses',
                        labelKey: 'direcciones',
                        panel: (
                            <WorksiteLocationsPanel
                                baseUrl={`/admin/companies/worksites/${worksite.id}/locations`}
                                refreshKey={tableKey}
                                onRefresh={refreshLocations}
                                onEdit={openLocationDialog}
                                canDelete={can.delete}
                            />
                        ),
                    },
                ]}
            />

            {dialog.session > 0 ? (
                <WorksiteLocationDialog
                    key={dialog.session}
                    baseUrl={`/admin/companies/worksites/${worksite.id}/locations`}
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                    location={dialog.location}
                    defaultFeatured={location_default_featured}
                    onSaved={refreshLocations}
                />
            ) : null}
        </AppLayout>
    );
}
