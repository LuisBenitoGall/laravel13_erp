import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { TariffRow } from '@/types/catalog';

import TariffForm from './components/TariffForm';

type Props = {
    tariff: TariffRow;
};

export default function Edit({ tariff }: Props) {
    const { i18n } = useTranslation();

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

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'tarifas',
                suboptionKey: 'editar',
                optionHref: '/admin/products/tariffs',
            }}
            backHref="/admin/products/tariffs"
            actions={[]}
        >
            <div className="w-full space-y-4">
                <RecordSummary
                    titleKey="edicion_tarifa"
                    titleParams={{ name: tariff.name }}
                    fields={summaryFields}
                />
                <TariffForm
                    mode="edit"
                    method="put"
                    submitUrl={`/admin/products/tariffs/${tariff.id}`}
                    initial={tariff}
                />
            </div>
        </AppLayout>
    );
}
