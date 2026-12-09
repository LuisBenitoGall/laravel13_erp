import AppLayout from '@/Layouts/AppLayout';
import CommercialLinkCreateForm, {
    type CommercialLinkOption,
} from '@/Pages/Admin/Customers/components/CommercialLinkCreateForm';

type Props = {
    provider_options: CommercialLinkOption[];
};

export default function Create({ provider_options }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'proveedores',
                suboptionKey: 'proveedor_nuevo',
                optionHref: '/admin/companies/providers',
            }}
            backHref="/admin/companies/providers"
            actions={[]}
        >
            <CommercialLinkCreateForm
                role="provider"
                options={provider_options}
                submitUrl="/admin/companies/providers"
                cancelHref="/admin/companies/providers"
            />
        </AppLayout>
    );
}
