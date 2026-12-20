import { useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Field, FormHelpScope, NumberInput, Select, type SelectOption } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { getJson } from '@/lib/http';

export type PremiumProductRow = {
    id: number;
    product_id: number;
    product_ref: string | null;
    product_name: string;
    discount_rate?: string;
    margin_rate?: string;
};

export type PremiumProductOption = {
    id: number;
    ref: string | null;
    name: string;
};

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    baseUrl: string;
    optionsUrl: string;
    rateField: 'discount_rate' | 'margin_rate';
    rateLabelKey: string;
    row: PremiumProductRow | null;
    helpScope: string;
};

export default function PremiumProductDialog({
    open,
    onOpenChange,
    baseUrl,
    optionsUrl,
    rateField,
    rateLabelKey,
    row,
    helpScope,
}: Props) {
    const { t } = useTranslation();
    const isEdit = row !== null;
    const [options, setOptions] = useState<SelectOption[]>([]);
    const [loading, setLoading] = useState(false);

    const form = useForm({
        product_id: row ? String(row.product_id) : '',
        [rateField]: row ? String(row[rateField] ?? '') : '',
    });

    const loadOptions = (query = '') => {
        setLoading(true);
        const url = query.trim() === '' ? optionsUrl : `${optionsUrl}?q=${encodeURIComponent(query)}`;
        getJson<{ data: PremiumProductOption[] }>(url)
            .then((payload) => {
                setOptions(
                    payload.data.map((item) => ({
                        value: String(item.id),
                        label: item.ref ? `${item.ref} — ${item.name}` : item.name,
                    })),
                );
            })
            .catch(() => {
                setOptions([]);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        if (!open) {
            return;
        }

        form.setData({
            product_id: row ? String(row.product_id) : '',
            [rateField]: row ? String(row[rateField] ?? '') : '',
        });
        form.clearErrors();

        if (!isEdit) {
            loadOptions();
        }
        // Dialog open/row identity drives reset; form helpers are stable enough here.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, row?.id, isEdit, rateField]);

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        const payload = {
            [rateField]: form.data[rateField],
            ...(isEdit ? {} : { product_id: form.data.product_id }),
        };

        const visit = {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
            onError: (errors: Record<string, string>) => {
                const message = Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        };

        if (isEdit && row) {
            form.transform(() => payload);
            form.put(`${baseUrl}/${row.id}`, visit);
            return;
        }

        form.transform(() => payload);
        form.post(baseUrl, visit);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? t('editar_producto_premium') : t('anadir_producto_premium')}
                    </DialogTitle>
                </DialogHeader>
                <FormHelpScope value={helpScope}>
                    <form onSubmit={onSubmit} className="space-y-4">
                        {isEdit ? (
                            <p className="text-sm text-slate-700">
                                {row?.product_ref ? `${row.product_ref} — ` : ''}
                                {row?.product_name}
                            </p>
                        ) : (
                            <Field
                                label={t('producto')}
                                htmlFor="premium-product-id"
                                fieldKey="product_id"
                                error={form.errors.product_id}
                                required
                            >
                                <Select
                                    id="premium-product-id"
                                    options={options}
                                    value={form.data.product_id}
                                    onChange={(value) => form.setData('product_id', value)}
                                    onSearch={loadOptions}
                                    loading={loading}
                                    placeholder={t('buscar')}
                                />
                            </Field>
                        )}
                        <Field
                            label={t(rateLabelKey)}
                            htmlFor="premium-product-rate"
                            fieldKey={rateField}
                            error={form.errors[rateField]}
                            required
                        >
                            <NumberInput
                                id="premium-product-rate"
                                decimals={4}
                                value={String(form.data[rateField] ?? '')}
                                onChange={(value) => form.setData(rateField, value)}
                            />
                        </Field>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                                {t('cancelar')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
