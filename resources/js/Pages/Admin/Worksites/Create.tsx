import AppLayout from '@/Layouts/AppLayout';

import WorksiteForm from './components/WorksiteForm';

export default function Create() {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'centros_de_coste',
                suboptionKey: 'nuevo_centro_coste',
                optionHref: '/admin/companies/worksites',
            }}
            backHref="/admin/companies/worksites"
            actions={[]}
        >
            <WorksiteForm mode="create" method="post" submitUrl="/admin/companies/worksites" />
        </AppLayout>
    );
}
