import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { ProfitMarginRow } from '@/types/catalog';

import ProfitMarginForm from './components/ProfitMarginForm';

type Props = {
    profitMargin: ProfitMarginRow;
};

export default function Edit({ profitMargin }: Props) {
    const { i18n } = useTranslation();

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

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'margenes_beneficio',
                suboptionKey: 'editar',
                optionHref: '/admin/products/profit-margins',
            }}
            backHref="/admin/products/profit-margins"
            actions={[]}
        >
            <div className="w-full space-y-4">
                <RecordSummary
                    titleKey="edicion_margen_beneficio"
                    titleParams={{ name: profitMargin.name }}
                    fields={summaryFields}
                />
                <ProfitMarginForm
                    mode="edit"
                    method="put"
                    submitUrl={`/admin/products/profit-margins/${profitMargin.id}`}
                    initial={profitMargin}
                />
            </div>
        </AppLayout>
    );
}
