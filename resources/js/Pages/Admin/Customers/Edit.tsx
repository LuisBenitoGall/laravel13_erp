import { router } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordSummary from '@/Components/Records/RecordSummary';
import { Button } from '@/Components/ui/button';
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
            actions={[
                {
                    type: 'button',
                    labelKey: 'obras',
                    icon: Building2,
                    onClick: () => router.visit(`/admin/companies/customers/${customer.id}/worksites`),
                },
            ]}
        >
            <div className="space-y-4">
                <RecordSummary
                    titleKey="edicion_cliente_comercial"
                    titleParams={{ name: customer.customer_name ?? '' }}
                    fields={summaryFields}
                />
                <section className="rounded-xl border border-slate-200 bg-white p-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 className="text-sm font-medium text-slate-900">{t('obras')}</h3>
                            <p className="text-sm text-slate-600">{t('obras_ayuda')}</p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                router.visit(`/admin/companies/customers/${customer.id}/worksites`)
                            }
                        >
                            {t('gestionar_obras')}
                        </Button>
                    </div>
                </section>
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
