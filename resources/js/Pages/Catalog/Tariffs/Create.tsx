import AppLayout from '@/Layouts/AppLayout';

import TariffForm from './components/TariffForm';

export default function Create() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'tarifas',
                suboptionKey: 'tarifa_nueva',
                optionHref: '/admin/products/tariffs',
            }}
            backHref="/admin/products/tariffs"
            actions={[]}
        >
            <TariffForm mode="create" method="post" submitUrl="/admin/products/tariffs" />
        </AppLayout>
    );
}
