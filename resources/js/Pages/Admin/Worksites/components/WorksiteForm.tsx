import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormActions, FormHelpScope, Input, Switch } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import type { WorksiteRow } from '@/types/admin';

type WorksiteFormData = {
    name: string;
    billing_center: boolean;
    status: WorksiteRow['status'];
};

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    initial?: Partial<Pick<WorksiteRow, 'name' | 'billing_center' | 'status'>>;
    /** `modal` = tab CP; create fuerza Active (sin switch status). */
    variant?: 'page' | 'modal';
    forceActiveOnCreate?: boolean;
    onCancel?: () => void;
    onSuccess?: () => void;
};

export default function WorksiteForm({
    mode,
    submitUrl,
    method = 'post',
    initial,
    variant = 'page',
    forceActiveOnCreate = false,
    onCancel,
    onSuccess,
}: Props) {
    const { t } = useTranslation();
    const isModal = variant === 'modal';
    const hideStatusOnCreate = mode === 'create' && (forceActiveOnCreate || isModal);

    const form = useForm<WorksiteFormData>({
        name: initial?.name ?? '',
        billing_center: initial?.billing_center ?? false,
        status: initial?.status ?? 'active',
    });

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            preserveState: isModal,
            onSuccess: () => onSuccess?.(),
        };
        if (hideStatusOnCreate) {
            form.transform((data) => ({
                name: data.name,
                billing_center: data.billing_center,
            }));
        }
        if (method === 'put') {
            form.put(submitUrl, options);
        } else {
            form.post(submitUrl, options);
        }
    };

    return (
        <FormHelpScope value="worksites">
            <form
                onSubmit={onSubmit}
                className={
                    isModal
                        ? 'space-y-4'
                        : 'space-y-4 rounded-xl border border-slate-200 bg-white p-6'
                }
                data-mode={mode}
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
                        maxLength={255}
                        disabled={form.processing}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>

                <div className="flex flex-row flex-wrap items-start gap-x-8 gap-y-3">
                    {!hideStatusOnCreate ? (
                        <Field
                            label={t('activo')}
                            htmlFor="worksite-status"
                            fieldKey="status"
                            error={form.errors.status}
                            tipAlign="center"
                            className="w-auto"
                        >
                            <Switch
                                id="worksite-status"
                                className="mt-1.5"
                                checked={form.data.status === 'active'}
                                disabled={form.processing}
                                onCheckedChange={(checked) =>
                                    form.setData('status', checked ? 'active' : 'inactive')
                                }
                            />
                        </Field>
                    ) : null}
                    <Field
                        label={t('centro_facturacion')}
                        htmlFor="worksite-billing-center"
                        fieldKey="billing_center"
                        error={form.errors.billing_center}
                        tipAlign="center"
                        className="w-auto"
                    >
                        <Switch
                            id="worksite-billing-center"
                            className="mt-1.5"
                            checked={form.data.billing_center}
                            disabled={form.processing}
                            onCheckedChange={(checked) => form.setData('billing_center', checked)}
                        />
                    </Field>
                </div>

                <FormActions>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => {
                            if (onCancel) {
                                onCancel();
                                return;
                            }
                            router.visit('/admin/companies/worksites');
                        }}
                    >
                        {t('cancelar')}
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>
        </FormHelpScope>
    );
}
