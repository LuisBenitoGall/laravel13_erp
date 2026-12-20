import { router, useForm } from '@inertiajs/react';
import { FormEvent, useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import type { SelectOption } from '@/Components/Form';
import { getJson } from '@/lib/http';
import type { WorksiteProviderProfitMarginRow } from '@/types/admin';

export type WorksiteProfitMarginPoolPayload = {
    assigned_profit_margins: WorksiteProviderProfitMarginRow[];
    profit_margin_options: SelectOption[];
};

type Options = {
    baseUrl: string;
    enabled?: boolean;
};

/** Pool CC×provider márgenes: refresh JSON + assign / setDefault / detach. */
export function useWorksiteProfitMarginPool({ baseUrl, enabled = true }: Options) {
    const { t } = useTranslation();
    const form = useForm({ profit_margin_id: '' });
    const [assigned, setAssigned] = useState<WorksiteProviderProfitMarginRow[]>([]);
    const [options, setOptions] = useState<SelectOption[]>([]);
    const [pendingDelete, setPendingDelete] = useState<WorksiteProviderProfitMarginRow | null>(
        null,
    );
    const [loading, setLoading] = useState(false);

    const applyPayload = useCallback((payload: WorksiteProfitMarginPoolPayload) => {
        setAssigned(payload.assigned_profit_margins);
        setOptions(payload.profit_margin_options);
    }, []);

    const refresh = useCallback(async () => {
        if (baseUrl === '') {
            return;
        }

        setLoading(true);
        try {
            const payload = await getJson<WorksiteProfitMarginPoolPayload>(baseUrl);
            applyPayload(payload);
        } catch {
            toast.error(t('error_carga'));
        } finally {
            setLoading(false);
        }
    }, [applyPayload, baseUrl, t]);

    useEffect(() => {
        if (!enabled || baseUrl === '') {
            return;
        }

        void refresh();
    }, [baseUrl, enabled, refresh]);

    const toastInertiaErrors = useCallback((errors: Record<string, string>) => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    const onAssign = useCallback(
        (event: FormEvent) => {
            event.preventDefault();
            if (!enabled || baseUrl === '' || form.data.profit_margin_id === '') {
                return;
            }

            form.post(baseUrl, {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset('profit_margin_id');
                    void refresh();
                },
                onError: toastInertiaErrors,
            });
        },
        [baseUrl, enabled, form, refresh, toastInertiaErrors],
    );

    const setDefault = useCallback(
        (row: WorksiteProviderProfitMarginRow) => {
            if (!enabled || row.is_default || baseUrl === '') {
                return;
            }

            router.put(
                `${baseUrl}/${row.id}`,
                { is_default: true },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        void refresh();
                    },
                    onError: toastInertiaErrors,
                },
            );
        },
        [baseUrl, enabled, refresh, toastInertiaErrors],
    );

    const confirmDetach = useCallback(() => {
        if (!enabled || pendingDelete === null || baseUrl === '') {
            return;
        }

        const id = pendingDelete.id;
        setPendingDelete(null);

        router.delete(`${baseUrl}/${id}`, {
            preserveScroll: true,
            onSuccess: () => {
                void refresh();
            },
            onError: toastInertiaErrors,
        });
    }, [baseUrl, enabled, pendingDelete, refresh, toastInertiaErrors]);

    const resetForm = useCallback(() => {
        form.reset('profit_margin_id');
        setPendingDelete(null);
    }, [form]);

    return {
        form,
        assigned,
        options,
        loading,
        pendingDelete,
        setPendingDelete,
        refresh,
        onAssign,
        setDefault,
        confirmDetach,
        resetForm,
    };
}
