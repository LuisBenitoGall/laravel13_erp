import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';

import CustomerForm, { type CustomerFormInitial } from './components/CustomerForm';

type Props = {
    customer: CustomerFormInitial & {
        id: number;
        created_at?: string | null;
        updated_at?: string | null;
    };
};

export default function Edit({ customer }: Props) {
    const { t, i18n } = useTranslation();

    const summaryFields = useMemo(
        () => [
            {
                labelKey: 'cliente_modalidad_precio',
                value:
                    customer.pricing_mode === 'discount'
                        ? t('cliente_modalidad_discount')
                        : customer.pricing_mode === 'margin'
                          ? t('cliente_modalidad_margin')
                          : t('cliente_modalidad_none'),
            },
            ...auditRecordSummaryFields({
                created_at: formatDate(customer.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(customer.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [customer, i18n.language, t],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'editar',
                optionHref: '/admin/companies/customers',
            }}
            backHref="/admin/companies/customers"
            actions={[]}
        >
            <div className="space-y-4">
                <RecordSummary
                    titleKey="edicion_cliente_comercial"
                    titleParams={{ name: customer.customer_name ?? '' }}
                    fields={summaryFields}
                />
                <CustomerForm
                    mode="edit"
                    method="put"
                    submitUrl={`/admin/companies/customers/${customer.id}`}
                    initial={customer}
                />
            </div>
        </AppLayout>
    );
}
