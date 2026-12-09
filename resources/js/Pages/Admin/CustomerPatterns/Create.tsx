import NumberingPatternForm from '@/Components/Numbering/NumberingPatternForm';
import AppLayout from '@/Layouts/AppLayout';
import type { NumberingPatternLimits } from '@/types/numbering';

const BASE_URL = '/admin/companies/customer-patterns';

type Props = {
    limits: NumberingPatternLimits;
};

export default function Create({ limits }: Props) {
    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'patrones_clientes',
                suboptionKey: 'patron_nuevo',
                optionHref: BASE_URL,
            }}
            backHref={BASE_URL}
            actions={[]}
        >
            <NumberingPatternForm
                mode="create"
                submitUrl={BASE_URL}
                indexUrl={BASE_URL}
                helpScope="customer_patterns"
                idPrefix="customer-pattern"
                limits={limits}
            />
        </AppLayout>
    );
}
