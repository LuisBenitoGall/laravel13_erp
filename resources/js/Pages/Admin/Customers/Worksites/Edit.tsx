import { useTranslation } from 'react-i18next';

import AppLayout from '@/Layouts/AppLayout';

import WorksiteForm, { type WorksiteFormInitial } from './components/WorksiteForm';

type CustomerProps = {
    id: number;
    customer_name?: string | null;
    pricing_mode: 'none' | 'discount' | 'margin';
};

type Props = {
    customer: CustomerProps;
    worksite: WorksiteFormInitial & { id: number };
};

export default function Edit({ customer, worksite }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'editar',
                optionHref: '/admin/companies/customers',
            }}
            backHref={`/admin/companies/customers/${customer.id}/worksites`}
            actions={[]}
        >
            <div className="mb-4">
                <h2 className="text-lg font-semibold text-slate-900">
                    {t('edicion_obra', { name: worksite.name ?? '' })}
                </h2>
            </div>
            <WorksiteForm
                mode="edit"
                method="put"
                submitUrl={`/admin/companies/customers/${customer.id}/worksites/${worksite.id}`}
                customerPricingMode={customer.pricing_mode}
                initial={worksite}
            />
        </AppLayout>
    );
}
