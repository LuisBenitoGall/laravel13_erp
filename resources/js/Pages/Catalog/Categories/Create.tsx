import AppLayout from '@/Layouts/AppLayout';
import type { CategoryParentOption } from '@/types/catalog';

import CategoryForm from './components/CategoryForm';

type Props = {
    parent_options: CategoryParentOption[];
};

export default function Create({ parent_options }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'categorias',
                suboptionKey: 'categoria_nueva',
                optionHref: '/admin/products/categories',
            }}
            backHref="/admin/products/categories"
            actions={[]}
        >
            <CategoryForm
                mode="create"
                method="post"
                submitUrl="/admin/products/categories"
                parentOptions={parent_options}
            />
        </AppLayout>
    );
}
