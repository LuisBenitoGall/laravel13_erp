import AppLayout from '@/Layouts/AppLayout';

import CustomerForm, { type CustomerOption } from './components/CustomerForm';

type Props = {
    customer_options: CustomerOption[];
};

export default function Create({ customer_options }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'cliente_nuevo',
                optionHref: '/companies/customers',
            }}
            backHref="/companies/customers"
            actions={[]}
        >
            <CustomerForm
                mode="create"
                method="post"
                submitUrl="/companies/customers"
                customerOptions={customer_options}
            />
        </AppLayout>
    );
}
