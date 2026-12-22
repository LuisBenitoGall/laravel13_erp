import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { GeoOption, StoreRow } from '@/types/inventory';

import StoreForm from './components/StoreForm';

type Props = {
    store: StoreRow;
    countries: GeoOption[];
};

export default function Edit({ store, countries }: Props) {
    const { i18n } = useTranslation();

    const summaryFields = useMemo(
        () =>
            auditRecordSummaryFields({
                created_at: formatDate(store.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(store.updated_at ?? null, i18n.language) || undefined,
            }),
        [store.created_at, store.updated_at, i18n.language],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'almacenes',
                suboptionKey: 'editar',
                optionHref: '/admin/stocks/stores',
            }}
            backHref="/admin/stocks/stores"
            actions={[]}
        >
            <div className="w-full space-y-4">
                <RecordSummary
                    titleKey="edicion_almacen"
                    titleParams={{ name: store.name }}
                    fields={summaryFields}
                />
                <StoreForm
                    mode="edit"
                    method="put"
                    submitUrl={`/admin/stocks/stores/${store.id}`}
                    countries={countries}
                    initial={store}
                />
            </div>
        </AppLayout>
    );
}
