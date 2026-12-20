import { Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { TariffRow } from '@/types/catalog';

import PremiumProductDialog, { type PremiumProductRow } from '../components/PremiumProductDialog';
import PremiumProductsPanel from '../components/PremiumProductsPanel';
import TariffForm from './components/TariffForm';

type Props = {
    tariff: TariffRow;
    premium_products?: PremiumProductRow[];
    can?: { update: boolean };
};

type PremiumDialogState = {
    session: number;
    open: boolean;
    row: PremiumProductRow | null;
};

export default function Edit({ tariff, premium_products = [], can }: Props) {
    const { i18n } = useTranslation();
    const canUpdate = can?.update ?? false;
    const [dialog, setDialog] = useState<PremiumDialogState>({
        session: 0,
        open: false,
        row: null,
    });

    const summaryFields = useMemo(
        () => [
            { labelKey: 'slug', value: tariff.slug },
            ...auditRecordSummaryFields({
                created_at: formatDate(tariff.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(tariff.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [tariff.slug, tariff.created_at, tariff.updated_at, i18n.language],
    );

    const openPremiumDialog = useCallback((row: PremiumProductRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, row }));
    }, []);

    const actions: ViewAction[] = canUpdate
        ? [
              {
                  type: 'button',
                  labelKey: 'anadir_producto_premium',
                  icon: Plus,
                  onClick: () => openPremiumDialog(null),
              },
          ]
        : [];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'tarifas',
                suboptionKey: 'editar',
                optionHref: '/admin/products/tariffs',
            }}
            backHref="/admin/products/tariffs"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_tarifa"
                        titleParams={{ name: tariff.name }}
                        fields={summaryFields}
                    />
                }
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <TariffForm
                                mode="edit"
                                method="put"
                                submitUrl={`/admin/products/tariffs/${tariff.id}`}
                                initial={tariff}
                            />
                        ),
                    },
                    {
                        id: 'premium',
                        labelKey: 'productos_premium',
                        panel: (
                            <PremiumProductsPanel
                                baseUrl={`/admin/products/tariffs/${tariff.id}/premium-products`}
                                rateField="discount_rate"
                                rateLabelKey="descuento"
                                rows={premium_products}
                                canUpdate={canUpdate}
                                onEdit={openPremiumDialog}
                            />
                        ),
                    },
                ]}
            />

            {dialog.session > 0 ? (
                <PremiumProductDialog
                    key={dialog.session}
                    baseUrl={`/admin/products/tariffs/${tariff.id}/premium-products`}
                    optionsUrl={`/admin/products/tariffs/${tariff.id}/premium-products/options`}
                    rateField="discount_rate"
                    rateLabelKey="descuento"
                    row={dialog.row}
                    helpScope="tariffs"
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                />
            ) : null}
        </AppLayout>
    );
}
