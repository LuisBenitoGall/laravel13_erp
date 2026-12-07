import { useTranslation } from 'react-i18next';

import AppLayout from '@/Layouts/AppLayout';

import WorksiteForm from './components/WorksiteForm';

type CustomerProps = {
    id: number;
    customer_name?: string | null;
    pricing_mode: 'none' | 'discount' | 'margin';
};

type Props = {
    customer: CustomerProps;
};

export default function Create({ customer }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'obra_nueva',
                optionHref: '/admin/companies/customers',
            }}
            backHref={`/admin/companies/customers/${customer.id}/worksites`}
            actions={[]}
        >
            <div className="mb-4">
                <h2 className="text-lg font-semibold text-slate-900">
                    {t('obra_nueva_para', { name: customer.customer_name ?? '' })}
                </h2>
            </div>
            <WorksiteForm
                mode="create"
                method="post"
                submitUrl={`/admin/companies/customers/${customer.id}/worksites`}
                customerPricingMode={customer.pricing_mode}
            />
        </AppLayout>
    );
}
