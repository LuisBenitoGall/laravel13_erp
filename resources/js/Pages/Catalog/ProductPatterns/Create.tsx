import NumberingPatternForm from '@/Components/Numbering/NumberingPatternForm';
import AppLayout from '@/Layouts/AppLayout';
import type { ProductPatternLimits } from '@/types/catalog';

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
            <NumberingPatternForm
                mode="create"
                submitUrl="/admin/products/patterns"
                indexUrl="/admin/products/patterns"
                helpScope="product_patterns"
                idPrefix="product-pattern"
                limits={limits}
            />
        </AppLayout>
    );
}
