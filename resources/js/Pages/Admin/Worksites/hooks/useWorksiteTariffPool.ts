import { router, useForm } from '@inertiajs/react';
import { FormEvent, useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import type { SelectOption } from '@/Components/Form';
import { getJson } from '@/lib/http';
import type { WorksiteProviderTariffRow } from '@/types/admin';

export type WorksiteTariffPoolPayload = {
    assigned_tariffs: WorksiteProviderTariffRow[];
    tariff_options: SelectOption[];
};

type Options = {
    baseUrl: string;
    enabled?: boolean;
    /** Props iniciales (Edit Worksite); si faltan y enabled, GET al montar. */
    initialAssigned?: WorksiteProviderTariffRow[];
    initialOptions?: SelectOption[];
};

/**
 * Pool CC×provider: refresh JSON + assign / setDefault / detach.
 * UI (lista Star vs tabla modal) queda fuera.
 */
export function useWorksiteTariffPool({
    baseUrl,
    enabled = true,
    initialAssigned,
    initialOptions,
}: Options) {
    const { t } = useTranslation();
    const form = useForm({ tariff_id: '' });
    const [assigned, setAssigned] = useState<WorksiteProviderTariffRow[]>(initialAssigned ?? []);
    const [options, setOptions] = useState<SelectOption[]>(initialOptions ?? []);
    const [pendingDelete, setPendingDelete] = useState<WorksiteProviderTariffRow | null>(null);
    const [loading, setLoading] = useState(false);

    const applyPayload = useCallback((payload: WorksiteTariffPoolPayload) => {
        setAssigned(payload.assigned_tariffs);
        setOptions(payload.tariff_options);
    }, []);

    const refresh = useCallback(async () => {
        if (baseUrl === '') {
            return;
        }

        setLoading(true);
        try {
            const payload = await getJson<WorksiteTariffPoolPayload>(baseUrl);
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

        if (initialAssigned !== undefined && initialOptions !== undefined) {
            setAssigned(initialAssigned);
            setOptions(initialOptions);

            return;
        }

        void refresh();
    }, [baseUrl, enabled, initialAssigned, initialOptions, refresh]);

    const toastInertiaErrors = useCallback((errors: Record<string, string>) => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    const onAssign = useCallback(
        (event: FormEvent) => {
            event.preventDefault();
            if (!enabled || baseUrl === '' || form.data.tariff_id === '') {
                return;
            }

            form.post(baseUrl, {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset('tariff_id');
                    void refresh();
                },
                onError: toastInertiaErrors,
            });
        },
        [baseUrl, enabled, form, refresh, toastInertiaErrors],
    );

    const setDefault = useCallback(
        (row: WorksiteProviderTariffRow) => {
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
        form.reset('tariff_id');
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
