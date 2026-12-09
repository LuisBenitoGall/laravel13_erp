import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import NumberingPatternForm from '@/Components/Numbering/NumberingPatternForm';
import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { ProductPatternRow } from '@/types/catalog';

type Props = {
    pattern: ProductPatternRow;
};

export default function Edit({ pattern }: Props) {
    const { i18n } = useTranslation();

    const summaryFields = useMemo(
        () => [
            { labelKey: 'slug', value: pattern.slug },
            ...auditRecordSummaryFields({
                created_at: formatDate(pattern.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(pattern.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [pattern.slug, pattern.created_at, pattern.updated_at, i18n.language],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'articulos_patrones',
                suboptionKey: 'editar',
                optionHref: '/admin/products/patterns',
            }}
            backHref="/admin/products/patterns"
            actions={[]}
        >
            <div className="w-full space-y-4">
                <RecordSummary
                    titleKey="edicion_patron"
                    titleParams={{ name: pattern.name }}
                    fields={summaryFields}
                />
                <NumberingPatternForm
                    mode="edit"
                    submitUrl={`/admin/products/patterns/${pattern.id}`}
                    indexUrl="/admin/products/patterns"
                    helpScope="product_patterns"
                    idPrefix="product-pattern"
                    initial={pattern}
                />
            </div>
        </AppLayout>
    );
}
