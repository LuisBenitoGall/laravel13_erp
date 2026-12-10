import { router, useForm } from '@inertiajs/react';
import { FormEvent, useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    Input,
    InputGroup,
    NumberInput,
    Select,
    Textarea,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import type { TariffRow, TariffStatus } from '@/types/catalog';

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    initial?: Partial<TariffRow>;
};

export default function TariffForm({ mode, submitUrl, method, initial }: Props) {
    const { t } = useTranslation();
    const resolvedMethod = method ?? (mode === 'edit' ? 'put' : 'post');

    const form = useForm({
        name: initial?.name ?? '',
        description: initial?.description ?? '',
        discount_rate: initial?.discount_rate ?? '0',
        status: (initial?.status ?? 'active') as TariffStatus,
    });

    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (resolvedMethod === 'put') {
            form.put(submitUrl, { preserveScroll: true });
        } else {
            form.post(submitUrl);
        }
    };

    return (
        <FormHelpScope value="tariffs">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-mode={mode}
            >
                <Field
                    label={t('nombre')}
                    htmlFor="tariff-name"
                    fieldKey="name"
                    error={form.errors.name}
                    required
                >
                    <Input
                        id="tariff-name"
                        value={form.data.name}
                        maxLength={255}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>

                {mode === 'edit' && initial?.slug ? (
                    <Field label={t('slug')} htmlFor="tariff-slug" fieldKey="slug">
                        <Input id="tariff-slug" value={initial.slug} readOnly disabled />
                    </Field>
                ) : null}

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('descuento')}
                        htmlFor="tariff-discount-rate"
                        fieldKey="discount_rate"
                        error={form.errors.discount_rate}
                        required
                    >
                        <InputGroup addon="%">
                            <NumberInput
                                id="tariff-discount-rate"
                                decimals={4}
                                value={form.data.discount_rate}
                                onChange={(value) => form.setData('discount_rate', value)}
                            />
                        </InputGroup>
                    </Field>

                    <Field
                        label={t('estado')}
                        htmlFor="tariff-status"
                        fieldKey="status"
                        error={form.errors.status}
                    >
                        <Select
                            id="tariff-status"
                            options={statusOptions}
                            value={form.data.status}
                            onChange={(value) => form.setData('status', value as TariffStatus)}
                            placeholder={t('elegir')}
                        />
                    </Field>
                </div>

                <Field
                    label={t('descripcion')}
                    htmlFor="tariff-description"
                    fieldKey="description"
                    error={form.errors.description}
                >
                    <Textarea
                        id="tariff-description"
                        value={form.data.description}
                        rows={3}
                        onChange={(e) => form.setData('description', e.target.value)}
                    />
                </Field>

                <FormActions>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => router.visit('/admin/products/tariffs')}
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
