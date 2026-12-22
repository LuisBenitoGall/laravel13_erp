import AppLayout from '@/Layouts/AppLayout';
import type { GeoOption } from '@/types/inventory';

import StoreForm from './components/StoreForm';

type Props = {
    countries: GeoOption[];
};

export default function Create({ countries }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'almacenes',
                suboptionKey: 'almacen_nuevo',
                optionHref: '/admin/stocks/stores',
            }}
            backHref="/admin/stocks/stores"
            actions={[]}
        >
            <StoreForm
                mode="create"
                method="post"
                submitUrl="/admin/stocks/stores"
                countries={countries}
            />
        </AppLayout>
    );
}
