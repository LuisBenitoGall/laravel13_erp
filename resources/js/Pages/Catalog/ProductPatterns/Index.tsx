import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import NumberingPatternTable from '@/Components/Numbering/NumberingPatternTable';
import AppLayout from '@/Layouts/AppLayout';

export default function Index() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'articulos_patrones',
                suboptionKey: 'dashboard',
                optionHref: '/admin/products/patterns',
            }}
            showBack={false}
            actions={[
                {
                    type: 'button',
                    labelKey: 'patron_nuevo',
                    icon: Plus,
                    onClick: () => router.visit('/admin/products/patterns/create'),
                },
            ]}
        >
            <NumberingPatternTable baseUrl="/admin/products/patterns" persistKey="catalog.product-patterns" />
        </AppLayout>
    );
}
