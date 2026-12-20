import { Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { ProfitMarginRow } from '@/types/catalog';

import PremiumProductDialog, { type PremiumProductRow } from '../components/PremiumProductDialog';
import PremiumProductsPanel from '../components/PremiumProductsPanel';
import ProfitMarginForm from './components/ProfitMarginForm';

type Props = {
    profitMargin: ProfitMarginRow;
    premium_products?: PremiumProductRow[];
    can?: { update: boolean };
};

type PremiumDialogState = {
    session: number;
    open: boolean;
    row: PremiumProductRow | null;
};

export default function Edit({ profitMargin, premium_products = [], can }: Props) {
    const { i18n } = useTranslation();
    const canUpdate = can?.update ?? false;
    const [dialog, setDialog] = useState<PremiumDialogState>({
        session: 0,
        open: false,
        row: null,
    });

    const summaryFields = useMemo(
        () => [
            { labelKey: 'slug', value: profitMargin.slug },
            ...auditRecordSummaryFields({
                created_at: formatDate(profitMargin.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(profitMargin.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [profitMargin.slug, profitMargin.created_at, profitMargin.updated_at, i18n.language],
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
                optionKey: 'margenes_beneficio',
                suboptionKey: 'editar',
                optionHref: '/admin/products/profit-margins',
            }}
            backHref="/admin/products/profit-margins"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_margen_beneficio"
                        titleParams={{ name: profitMargin.name }}
                        fields={summaryFields}
                    />
                }
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <ProfitMarginForm
                                mode="edit"
                                method="put"
                                submitUrl={`/admin/products/profit-margins/${profitMargin.id}`}
                                initial={profitMargin}
                            />
                        ),
                    },
                    {
                        id: 'premium',
                        labelKey: 'productos_premium',
                        panel: (
                            <PremiumProductsPanel
                                baseUrl={`/admin/products/profit-margins/${profitMargin.id}/premium-products`}
                                rateField="margin_rate"
                                rateLabelKey="margen_beneficio"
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
                    baseUrl={`/admin/products/profit-margins/${profitMargin.id}/premium-products`}
                    optionsUrl={`/admin/products/profit-margins/${profitMargin.id}/premium-products/options`}
                    rateField="margin_rate"
                    rateLabelKey="margen_beneficio"
                    row={dialog.row}
                    helpScope="profit-margins"
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                />
            ) : null}
        </AppLayout>
    );
}
