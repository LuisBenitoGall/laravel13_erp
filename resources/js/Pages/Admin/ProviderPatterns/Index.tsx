import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import NumberingPatternTable from '@/Components/Numbering/NumberingPatternTable';
import AppLayout from '@/Layouts/AppLayout';

const BASE_URL = '/admin/companies/provider-patterns';

export default function Index() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'patrones_proveedores',
                suboptionKey: 'dashboard',
                optionHref: BASE_URL,
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'patron_nuevo',
                    icon: Plus,
                    onClick: () => router.visit(`${BASE_URL}/create`),
                },
            ]}
        >
            <NumberingPatternTable baseUrl={BASE_URL} persistKey="admin.provider-patterns" />
        </AppLayout>
    );
}
