import AppLayout from '@/Layouts/AppLayout';
import type { ProductPatternLimits } from '@/types/catalog';

import ProductPatternForm from './components/ProductPatternForm';

type Props = {
    limits: ProductPatternLimits;
};

export default function Create({ limits }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'articulos_patrones',
                suboptionKey: 'patron_nuevo',
                optionHref: '/admin/products/patterns',
            }}
            backHref="/admin/products/patterns"
            actions={[]}
        >
            <ProductPatternForm mode="create" submitUrl="/admin/products/patterns" limits={limits} />
        </AppLayout>
    );
}
