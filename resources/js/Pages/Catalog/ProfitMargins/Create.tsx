import AppLayout from '@/Layouts/AppLayout';

import ProfitMarginForm from './components/ProfitMarginForm';

export default function Create() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'margenes_beneficio',
                suboptionKey: 'margen_beneficio_nuevo',
                optionHref: '/admin/products/profit-margins',
            }}
            backHref="/admin/products/profit-margins"
            actions={[]}
        >
            <ProfitMarginForm
                mode="create"
                method="post"
                submitUrl="/admin/products/profit-margins"
            />
        </AppLayout>
    );
}
