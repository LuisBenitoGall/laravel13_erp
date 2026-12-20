import { ArrowLeft, Plus } from 'lucide-react';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/Components/ui/button';
import WorksiteLocationDialog from '@/Pages/Admin/Worksites/components/WorksiteLocationDialog';
import WorksiteLocationsPanel from '@/Pages/Admin/Worksites/components/WorksiteLocationsPanel';
import WorksiteProfitMarginsDialog from '@/Pages/Admin/Worksites/components/WorksiteProfitMarginsDialog';
import WorksiteTariffsDialog from '@/Pages/Admin/Worksites/components/WorksiteTariffsDialog';
import type { WorksiteLocationRow, WorksiteRow } from '@/types/admin';

import CommercialLinkWorksitesPanel from './CommercialLinkWorksitesPanel';

type PricingMode = 'none' | 'discount' | 'margin';

type Props = {
    baseUrl: string;
    persistKey: string;
    refreshKey: number;
    onRefresh: () => void;
    onEditWorksite: (row: WorksiteRow) => void;
    canCreate: boolean;
    canManage: boolean;
    /** Modalidad del CP: botón Acciones precios según none/discount/margin. */
    pricingMode?: PricingMode;
};

type LocationDialogState = {
    session: number;
    open: boolean;
    location: WorksiteLocationRow | null;
};

type DrillDown = {
    worksite: WorksiteRow;
} | null;

/**
 * Tab Centros de coste CP: lista CC ↔ drill-down Direcciones (estado cliente).
 * Precios CC: modal tarifas o márgenes desde rowAction según pricingMode.
 */
export default function CommercialLinkWorksitesTab({
    baseUrl,
    persistKey,
    refreshKey,
    onRefresh,
    onEditWorksite,
    canCreate,
    canManage,
    pricingMode = 'none',
}: Props) {
    const { t } = useTranslation();
    const [drillDown, setDrillDown] = useState<DrillDown>(null);
    const [locationsKey, setLocationsKey] = useState(0);
    const [dialog, setDialog] = useState<LocationDialogState>({
        session: 0,
        open: false,
        location: null,
    });
    const [tariffsWorksite, setTariffsWorksite] = useState<WorksiteRow | null>(null);
    const [marginsWorksite, setMarginsWorksite] = useState<WorksiteRow | null>(null);

    const locationsUrl = drillDown ? `${baseUrl}/${drillDown.worksite.id}/locations` : '';

    const refreshLocations = useCallback(() => {
        setLocationsKey((key) => key + 1);
    }, []);

    const openLocations = useCallback((worksite: WorksiteRow) => {
        setDrillDown({ worksite });
        setLocationsKey((key) => key + 1);
    }, []);

    const openTariffs = useCallback((worksite: WorksiteRow) => {
        setTariffsWorksite(worksite);
    }, []);

    const openProfitMargins = useCallback((worksite: WorksiteRow) => {
        setMarginsWorksite(worksite);
    }, []);

    const backToWorksites = useCallback(() => {
        setDrillDown(null);
        setDialog({ session: 0, open: false, location: null });
    }, []);

    const openLocationDialog = useCallback((location: WorksiteLocationRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, location }));
    }, []);

    if (drillDown === null) {
        return (
            <>
                <CommercialLinkWorksitesPanel
                    baseUrl={baseUrl}
                    persistKey={persistKey}
                    refreshKey={refreshKey}
                    onRefresh={onRefresh}
                    onEdit={onEditWorksite}
                    onOpenLocations={openLocations}
                    onOpenTariffs={openTariffs}
                    onOpenProfitMargins={openProfitMargins}
                    canManage={canManage}
                    pricingMode={pricingMode}
                />

                <WorksiteTariffsDialog
                    open={tariffsWorksite !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setTariffsWorksite(null);
                        }
                    }}
                    worksite={tariffsWorksite}
                    canManage={canManage}
                />

                <WorksiteProfitMarginsDialog
                    open={marginsWorksite !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setMarginsWorksite(null);
                        }
                    }}
                    worksite={marginsWorksite}
                    canManage={canManage}
                />
            </>
        );
    }

    return (
        <div className="space-y-4" data-testid="commercial-link-worksite-locations">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <button
                    type="button"
                    onClick={backToWorksites}
                    className="inline-flex items-center gap-2 text-sm font-medium text-slate-700 hover:text-slate-900"
                >
                    <ArrowLeft className="size-4 shrink-0" aria-hidden />
                    <span>
                        {t('centros_de_coste')}
                        <span className="text-slate-400"> · </span>
                        {drillDown.worksite.name}
                    </span>
                </button>

                {canCreate ? (
                    <Button type="button" size="sm" onClick={() => openLocationDialog(null)}>
                        <Plus className="size-4" aria-hidden />
                        {t('anadir_direccion')}
                    </Button>
                ) : null}
            </div>

            <WorksiteLocationsPanel
                baseUrl={locationsUrl}
                persistKey={`${persistKey}.${drillDown.worksite.id}.locations`}
                refreshKey={locationsKey}
                onRefresh={refreshLocations}
                onEdit={openLocationDialog}
                canManage={canManage}
                canDelete={canManage}
            />

            {dialog.session > 0 ? (
                <WorksiteLocationDialog
                    key={dialog.session}
                    baseUrl={locationsUrl}
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                    location={dialog.location}
                    defaultFeatured
                    onSaved={refreshLocations}
                />
            ) : null}
        </div>
    );
}
