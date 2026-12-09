import AppLayout from '@/Layouts/AppLayout';

import CommercialLinkCreateForm, {
    type CommercialLinkOption,
} from './components/CommercialLinkCreateForm';

type Props = {
    customer_options: CommercialLinkOption[];
};

export default function Create({ customer_options }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'cliente_nuevo',
                optionHref: '/admin/companies/customers',
            }}
            backHref="/admin/companies/customers"
            actions={[]}
        >
            <CommercialLinkCreateForm
                role="customer"
                options={customer_options}
                submitUrl="/admin/companies/customers"
                cancelHref="/admin/companies/customers"
            />
        </AppLayout>
    );
}
