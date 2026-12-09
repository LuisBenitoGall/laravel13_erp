import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Checkbox, Field, FormActions, FormHelpScope, Input, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';

export type CommercialLinkRole = 'customer' | 'provider';

export type CommercialLinkOption = { value: string; label: string };

type Props = {
    /** `customer`: la contraparte es mi cliente · `provider`: la contraparte es mi proveedor. */
    role: CommercialLinkRole;
    options: CommercialLinkOption[];
    submitUrl: string;
    cancelHref: string;
};

type FormData = {
    counterpart: string;
    name: string;
    tradename: string;
    nif: string;
    also_inverse: boolean;
};

/**
 * Create cliente/proveedor en dos columnas: selector de Company existente | alta mínima
 * tutelada (razón social, nombre comercial, NIF). Mutuamente excluyentes (XOR).
 * Sin modalidad de precio. Checkbox opcional de vínculo inverso (default off).
 */
export default function CommercialLinkCreateForm({ role, options, submitUrl, cancelHref }: Props) {
    const { t } = useTranslation();

    const isCustomer = role === 'customer';
    const counterpartKey = isCustomer ? 'customer_id' : 'provider_id';
    const inverseKey = isCustomer ? 'also_provider' : 'also_customer';
    const scope = isCustomer ? 'customers' : 'providers';

    const form = useForm<FormData>({
        counterpart: '',
        name: '',
        tradename: '',
        nif: '',
        also_inverse: false,
    });

    const errors = form.errors as Record<string, string | undefined>;
    const hasSelection = form.data.counterpart !== '';
    const hasNewCompany =
        form.data.name.trim() !== '' || form.data.tradename.trim() !== '' || form.data.nif.trim() !== '';

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            [counterpartKey]: data.counterpart !== '' ? data.counterpart : null,
            name: data.counterpart !== '' ? null : data.name,
            tradename: data.counterpart !== '' ? null : data.tradename,
            nif: data.counterpart !== '' ? null : data.nif,
            [inverseKey]: data.also_inverse,
        }));
        form.post(submitUrl);
    };

    return (
        <FormHelpScope value={scope}>
            <form
                onSubmit={onSubmit}
                className="space-y-6 rounded-xl border border-slate-200 bg-white p-6"
                data-testid="commercial-link-create-form"
                data-role={role}
            >
                <p className="text-sm text-slate-600" data-testid="commercial-link-intro">
                    {t(isCustomer ? 'vinculo_create_intro_cliente' : 'vinculo_create_intro_proveedor')}
                </p>

                <div className="grid grid-cols-1 gap-6 md:grid-cols-[1fr_auto_1fr]">
                    <section className="space-y-4" data-testid="commercial-link-existing">
                        <h3 className="text-sm font-semibold text-slate-900">
                            {t('vinculo_empresa_existente')}
                        </h3>
                        <Field
                            label={t(isCustomer ? 'cliente_empresa' : 'proveedor_empresa')}
                            htmlFor="commercial-link-counterpart"
                            fieldKey={counterpartKey}
                            error={errors[counterpartKey]}
                        >
                            <Select
                                id="commercial-link-counterpart"
                                value={form.data.counterpart}
                                options={options}
                                disabled={form.processing || hasNewCompany}
                                onChange={(value) => form.setData('counterpart', value)}
                            />
                        </Field>
                        {hasSelection ? (
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => form.setData('counterpart', '')}
                            >
                                {t('vinculo_quitar_seleccion')}
                            </Button>
                        ) : null}
                    </section>

                    <div
                        className="hidden w-px self-stretch bg-slate-200 md:block"
                        role="separator"
                        aria-orientation="vertical"
                    />

                    <section className="space-y-4" data-testid="commercial-link-new">
                        <h3 className="text-sm font-semibold text-slate-900">
                            {t('vinculo_alta_nueva')}
                        </h3>
                        <Field
                            label={t('razon_social')}
                            htmlFor="commercial-link-name"
                            fieldKey="name"
                            error={errors.name}
                        >
                            <Input
                                id="commercial-link-name"
                                value={form.data.name}
                                maxLength={255}
                                disabled={form.processing || hasSelection}
                                onChange={(e) => form.setData('name', e.target.value)}
                            />
                        </Field>
                        <Field
                            label={t('nombre_comercial')}
                            htmlFor="commercial-link-tradename"
                            fieldKey="tradename"
                            error={errors.tradename}
                        >
                            <Input
                                id="commercial-link-tradename"
                                value={form.data.tradename}
                                maxLength={255}
                                disabled={form.processing || hasSelection}
                                onChange={(e) => form.setData('tradename', e.target.value)}
                            />
                        </Field>
                        <Field
                            label={t('nif')}
                            htmlFor="commercial-link-nif"
                            fieldKey="nif"
                            error={errors.nif}
                            className="md:max-w-xs"
                        >
                            <Input
                                id="commercial-link-nif"
                                value={form.data.nif}
                                maxLength={12}
                                disabled={form.processing || hasSelection}
                                onChange={(e) => form.setData('nif', e.target.value)}
                            />
                        </Field>
                        <p className="text-xs text-slate-500">{t('vinculo_alta_tutelada_ayuda')}</p>
                    </section>
                </div>

                <Field
                    label={t(isCustomer ? 'vinculo_tambien_proveedor' : 'vinculo_tambien_cliente')}
                    htmlFor="commercial-link-inverse"
                    fieldKey={inverseKey}
                    error={errors[inverseKey]}
                    tipAlign="center"
                    className="w-auto"
                >
                    <Checkbox
                        id="commercial-link-inverse"
                        className="mt-1.5"
                        checked={form.data.also_inverse}
                        disabled={form.processing}
                        onCheckedChange={(checked) => form.setData('also_inverse', checked)}
                    />
                </Field>

                <FormActions>
                    <Button type="button" variant="secondary" onClick={() => router.visit(cancelHref)}>
                        {t('cancelar')}
                    </Button>
                    <Button type="submit" disabled={form.processing || (!hasSelection && !hasNewCompany)}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>
        </FormHelpScope>
    );
}
