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
import type { ProfitMarginRow, ProfitMarginStatus } from '@/types/catalog';

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    method?: 'post' | 'put';
    initial?: Partial<ProfitMarginRow>;
};

export default function ProfitMarginForm({ mode, submitUrl, method, initial }: Props) {
    const { t } = useTranslation();
    const resolvedMethod = method ?? (mode === 'edit' ? 'put' : 'post');

    const form = useForm({
        name: initial?.name ?? '',
        description: initial?.description ?? '',
        margin_rate: initial?.margin_rate ?? '0',
        status: (initial?.status ?? 'active') as ProfitMarginStatus,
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
        <FormHelpScope value="profit-margins">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-mode={mode}
            >
                <Field
                    label={t('nombre')}
                    htmlFor="profit-margin-name"
                    fieldKey="name"
                    error={form.errors.name}
                    required
                >
                    <Input
                        id="profit-margin-name"
                        value={form.data.name}
                        maxLength={255}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>

                {/* {mode === 'edit' && initial?.slug ? (
                    <Field label={t('slug')} htmlFor="profit-margin-slug" fieldKey="slug">
                        <Input id="profit-margin-slug" value={initial.slug} readOnly disabled />
                    </Field>
                ) : null} */}

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('margen_beneficio')}
                        htmlFor="profit-margin-rate"
                        fieldKey="margin_rate"
                        error={form.errors.margin_rate}
                        required
                    >
                        <InputGroup addon="%">
                            <NumberInput
                                id="profit-margin-rate"
                                decimals={4}
                                value={form.data.margin_rate}
                                onChange={(value) => form.setData('margin_rate', value)}
                            />
                        </InputGroup>
                    </Field>

                    <Field
                        label={t('estado')}
                        htmlFor="profit-margin-status"
                        fieldKey="status"
                        error={form.errors.status}
                    >
                        <Select
                            id="profit-margin-status"
                            options={statusOptions}
                            value={form.data.status}
                            onChange={(value) =>
                                form.setData('status', value as ProfitMarginStatus)
                            }
                            placeholder={t('elegir')}
                        />
                    </Field>
                </div>

                <Field
                    label={t('descripcion')}
                    htmlFor="profit-margin-description"
                    fieldKey="description"
                    error={form.errors.description}
                >
                    <Textarea
                        id="profit-margin-description"
                        value={form.data.description}
                        rows={3}
                        onChange={(e) => form.setData('description', e.target.value)}
                    />
                </Field>

                <FormActions>
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => router.visit('/admin/products/profit-margins')}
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
