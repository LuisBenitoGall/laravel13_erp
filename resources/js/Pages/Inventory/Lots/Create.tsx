import { useForm } from '@inertiajs/react';
import { FormEvent, useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormActions, FormHelpScope, Input, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import AppLayout from '@/Layouts/AppLayout';
import type { LotProductOption } from '@/types/inventory';

type Props = {
    products: LotProductOption[];
};

export default function Create({ products }: Props) {
    const { t } = useTranslation();
    const form = useForm({
        product_id: '',
        code: '',
    });

    const productOptions = useMemo(
        () =>
            products.map((product) => ({
                value: String(product.id),
                label: product.ref ? `${product.name} · ${product.ref}` : product.name,
            })),
        [products],
    );

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/admin/stocks/lots');
    };

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'lotes',
                suboptionKey: 'lote_nuevo',
                optionHref: '/admin/stocks/lots',
            }}
            backHref="/admin/stocks/lots"
        >
            <FormHelpScope value="inventory">
                <form
                    onSubmit={onSubmit}
                    className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                >
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <Field
                            label={t('producto')}
                            htmlFor="lot-product"
                            fieldKey="product_id"
                            error={form.errors.product_id}
                            required
                        >
                            <Select
                                id="lot-product"
                                options={productOptions}
                                value={form.data.product_id}
                                onChange={(value) => form.setData('product_id', value)}
                                placeholder={t('elegir')}
                            />
                        </Field>
                        <Field
                            label={t('codigo')}
                            htmlFor="lot-code"
                            fieldKey="code"
                            error={form.errors.code}
                            required
                        >
                            <Input
                                id="lot-code"
                                value={form.data.code}
                                maxLength={50}
                                onChange={(event) => form.setData('code', event.target.value)}
                            />
                        </Field>
                    </div>
                    <FormActions>
                        <Button type="submit" disabled={form.processing}>
                            {t('guardar')}
                        </Button>
                    </FormActions>
                </form>
            </FormHelpScope>
        </AppLayout>
    );
}
