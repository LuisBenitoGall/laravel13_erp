import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    InputGroup,
    NumberInput,
    RadioGroup,
    Select,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';

export type CustomerOption = { value: string; label: string };

export type CustomerFormInitial = {
    id?: number;
    customer_id?: number;
    customer_name?: string | null;
    pricing_mode?: 'none' | 'discount' | 'margin';
    discount_rates?: string[];
    margin_rate?: string | null;
};

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    customerOptions?: CustomerOption[];
    initial?: CustomerFormInitial;
};

export default function CustomerForm({
    mode,
    submitUrl,
    method = 'post',
    customerOptions = [],
    initial,
}: Props) {
    const { t } = useTranslation();

    const form = useForm<{
        customer_id: string;
        pricing_mode: 'none' | 'discount' | 'margin';
        discount_rates: string[];
        margin_rate: string;
    }>({
        customer_id: initial?.customer_id ? String(initial.customer_id) : '',
        pricing_mode: initial?.pricing_mode ?? 'none',
        discount_rates:
            initial?.discount_rates && initial.discount_rates.length > 0
                ? initial.discount_rates.map(String)
                : [''],
        margin_rate: initial?.margin_rate ?? '',
    });

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();

        const payload = {
            ...form.data,
            discount_rates:
                form.data.pricing_mode === 'discount'
                    ? form.data.discount_rates.filter((rate) => rate.trim() !== '')
                    : [],
            margin_rate: form.data.pricing_mode === 'margin' ? form.data.margin_rate : null,
        };

        if (method === 'put') {
            form.transform(() => payload).put(submitUrl, { preserveScroll: true });
        } else {
            form.transform(() => payload).post(submitUrl);
        }
    };

    const setMode = (value: string) => {
        const pricing_mode = value as 'none' | 'discount' | 'margin';
        form.setData((data) => ({
            ...data,
            pricing_mode,
            discount_rates:
                pricing_mode === 'discount'
                    ? data.discount_rates.length > 0
                        ? data.discount_rates
                        : ['']
                    : [],
            margin_rate: pricing_mode === 'margin' ? data.margin_rate : '',
        }));
    };

    const updateRate = (index: number, value: string) => {
        const next = [...form.data.discount_rates];
        next[index] = value;
        form.setData('discount_rates', next);
    };

    const addRate = () => {
        form.setData('discount_rates', [...form.data.discount_rates, '']);
    };

    const removeRate = (index: number) => {
        const next = form.data.discount_rates.filter((_, i) => i !== index);
        form.setData('discount_rates', next.length > 0 ? next : ['']);
    };

    return (
        <FormHelpScope value="customers">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-testid="customer-pricing-form"
            >
                {mode === 'create' ? (
                    <Field
                        label={t('cliente_empresa')}
                        htmlFor="customer-id"
                        fieldKey="customer_id"
                        error={form.errors.customer_id}
                        required
                    >
                        <Select
                            id="customer-id"
                            value={form.data.customer_id}
                            options={customerOptions}
                            disabled={form.processing}
                            onChange={(value) => form.setData('customer_id', value)}
                        />
                    </Field>
                ) : (
                    <div>
                        <p className="text-xs text-slate-500">{t('cliente_empresa')}</p>
                        <p className="text-sm font-medium text-slate-900">
                            {initial?.customer_name ?? '—'}
                        </p>
                    </div>
                )}

                <Field
                    label={t('cliente_modalidad_precio')}
                    htmlFor="customer-pricing-mode"
                    fieldKey="pricing_mode"
                    error={form.errors.pricing_mode}
                    required
                >
                    <RadioGroup
                        id="customer-pricing-mode"
                        value={form.data.pricing_mode}
                        onChange={setMode}
                        disabled={form.processing}
                        options={[
                            { value: 'none', label: t('cliente_modalidad_none') },
                            { value: 'discount', label: t('cliente_modalidad_discount') },
                            { value: 'margin', label: t('cliente_modalidad_margin') },
                        ]}
                    />
                </Field>

                {form.data.pricing_mode === 'discount' ? (
                    <section className="max-w-xl space-y-3" data-testid="customer-discount-rates">
                        <p className="text-sm text-slate-600">{t('cliente_descuentos_ayuda')}</p>
                        {form.data.discount_rates.map((rate, index) => (
                            <div key={`rate-${index}`} className="flex items-end gap-2">
                                <Field
                                    label={`${t('descuento')} ${index + 1}`}
                                    htmlFor={`customer-discount-${index}`}
                                    fieldKey={`discount_rates.${index}`}
                                    error={
                                        form.errors[`discount_rates.${index}`] ??
                                        (index === 0 ? form.errors.discount_rates : undefined)
                                    }
                                    required={index === 0}
                                    className="min-w-0 flex-1"
                                >
                                    <InputGroup addon="%">
                                        <NumberInput
                                            id={`customer-discount-${index}`}
                                            decimals={4}
                                            value={rate}
                                            disabled={form.processing}
                                            onChange={(value) => updateRate(index, value)}
                                        />
                                    </InputGroup>
                                </Field>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={form.processing || form.data.discount_rates.length <= 1}
                                    onClick={() => removeRate(index)}
                                >
                                    {t('eliminar')}
                                </Button>
                            </div>
                        ))}
                        <Button type="button" variant="outline" disabled={form.processing} onClick={addRate}>
                            {t('cliente_anadir_descuento')}
                        </Button>
                    </section>
                ) : null}

                {form.data.pricing_mode === 'margin' ? (
                    <div className="max-w-xl" data-testid="customer-margin-rate">
                        <Field
                            label={t('cliente_margen')}
                            htmlFor="customer-margin-rate"
                            fieldKey="margin_rate"
                            error={form.errors.margin_rate}
                            required
                        >
                            <InputGroup addon="%">
                                <NumberInput
                                    id="customer-margin-rate"
                                    decimals={4}
                                    value={form.data.margin_rate}
                                    disabled={form.processing}
                                    onChange={(value) => form.setData('margin_rate', value)}
                                />
                            </InputGroup>
                        </Field>
                    </div>
                ) : null}

                {form.data.pricing_mode === 'none' ? (
                    <p className="text-sm text-slate-600">{t('cliente_modalidad_none_ayuda')}</p>
                ) : null}

                <FormActions>
                    <Button type="submit" disabled={form.processing}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>
        </FormHelpScope>
    );
}
