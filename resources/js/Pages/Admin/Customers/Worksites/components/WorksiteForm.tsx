import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    Input,
    InputGroup,
    NumberInput,
    Switch,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';

export type WorksiteFormInitial = {
    id?: number;
    name?: string;
    status?: 'active' | 'inactive';
    discount_rates?: string[] | null;
    margin_rate?: string | null;
};

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    customerPricingMode: 'none' | 'discount' | 'margin';
    initial?: WorksiteFormInitial;
};

export default function WorksiteForm({
    mode,
    submitUrl,
    method = 'post',
    customerPricingMode,
    initial,
}: Props) {
    const { t } = useTranslation();
    const showDiscount = customerPricingMode === 'discount';
    const showMargin = customerPricingMode === 'margin';

    const form = useForm<{
        name: string;
        status: 'active' | 'inactive';
        discount_rates: string[];
        margin_rate: string;
    }>({
        name: initial?.name ?? '',
        status: initial?.status ?? 'active',
        discount_rates:
            initial?.discount_rates && initial.discount_rates.length > 0
                ? initial.discount_rates.map(String)
                : [''],
        margin_rate: initial?.margin_rate ?? '',
    });

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();

        const payload = {
            name: form.data.name,
            status: form.data.status,
            discount_rates: showDiscount
                ? form.data.discount_rates.filter((rate) => rate.trim() !== '')
                : [],
            margin_rate: showMargin && form.data.margin_rate.trim() !== '' ? form.data.margin_rate : null,
        };

        if (method === 'put') {
            form.transform(() => payload).put(submitUrl, { preserveScroll: true });
        } else {
            form.transform(() => payload).post(submitUrl);
        }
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

    const clearOverrides = () => {
        form.setData((data) => ({
            ...data,
            discount_rates: [''],
            margin_rate: '',
        }));
    };

    return (
        <FormHelpScope value="worksites">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-testid="worksite-pricing-form"
            >
                <Field
                    label={t('nombre')}
                    htmlFor="worksite-name"
                    fieldKey="name"
                    error={form.errors.name}
                    required
                >
                    <Input
                        id="worksite-name"
                        value={form.data.name}
                        disabled={form.processing}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>

                <Field
                    label={t('activo')}
                    htmlFor="worksite-status"
                    fieldKey="status"
                    error={form.errors.status}
                    className="w-auto"
                >
                    <Switch
                        id="worksite-status"
                        checked={form.data.status === 'active'}
                        disabled={form.processing}
                        onCheckedChange={(checked) =>
                            form.setData('status', checked ? 'active' : 'inactive')
                        }
                    />
                </Field>

                {customerPricingMode === 'none' ? (
                    <p className="text-sm text-slate-600">{t('obra_hereda_pvp')}</p>
                ) : null}

                {showDiscount ? (
                    <section className="max-w-xl space-y-3" data-testid="worksite-discount-rates">
                        <p className="text-sm text-slate-600">{t('obra_descuentos_ayuda')}</p>
                        {form.data.discount_rates.map((rate, index) => (
                            <div key={`rate-${index}`} className="flex items-end gap-2">
                                <Field
                                    label={`${t('descuento')} ${index + 1}`}
                                    htmlFor={`worksite-discount-${index}`}
                                    fieldKey={`discount_rates.${index}`}
                                    error={
                                        form.errors[`discount_rates.${index}`] ??
                                        (index === 0 ? form.errors.discount_rates : undefined)
                                    }
                                    className="min-w-0 flex-1"
                                >
                                    <InputGroup addon="%">
                                        <NumberInput
                                            id={`worksite-discount-${index}`}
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
                        <div className="flex flex-wrap gap-2">
                            <Button type="button" variant="outline" disabled={form.processing} onClick={addRate}>
                                {t('cliente_anadir_descuento')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={clearOverrides}
                            >
                                {t('obra_limpiar_override')}
                            </Button>
                        </div>
                    </section>
                ) : null}

                {showMargin ? (
                    <div className="max-w-xl space-y-3" data-testid="worksite-margin-rate">
                        <p className="text-sm text-slate-600">{t('obra_margen_ayuda')}</p>
                        <Field
                            label={t('cliente_margen')}
                            htmlFor="worksite-margin-rate"
                            fieldKey="margin_rate"
                            error={form.errors.margin_rate}
                        >
                            <InputGroup addon="%">
                                <NumberInput
                                    id="worksite-margin-rate"
                                    decimals={4}
                                    value={form.data.margin_rate}
                                    disabled={form.processing}
                                    onChange={(value) => form.setData('margin_rate', value)}
                                />
                            </InputGroup>
                        </Field>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={clearOverrides}
                        >
                            {t('obra_limpiar_override')}
                        </Button>
                    </div>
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
