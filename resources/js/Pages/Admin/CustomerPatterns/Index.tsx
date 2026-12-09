import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import NumberingPatternTable from '@/Components/Numbering/NumberingPatternTable';
import AppLayout from '@/Layouts/AppLayout';

const BASE_URL = '/admin/companies/customer-patterns';

export default function Index() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'patrones_clientes',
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
            <NumberingPatternTable baseUrl={BASE_URL} persistKey="admin.customer-patterns" />
        </AppLayout>
    );
}
