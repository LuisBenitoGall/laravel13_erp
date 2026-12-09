import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import type { WorkplaceRow } from '@/Pages/Admin/Workplaces/Index';
import WorkplaceForm from '@/Pages/Admin/Workplaces/components/WorkplaceForm';

type GeoOption = { id: number; name: string };

type Props = {
    baseUrl: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** null = alta; fila = edición (payload parcial; geo se rellena al editar si viene). */
    workplace: (WorkplaceRow & {
        address?: string | null;
        country_id?: number | null;
        province_id?: number | null;
        town_id?: number | null;
    }) | null;
    onSaved: () => void;
};

async function fetchJson<T>(url: string): Promise<T> {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return response.json() as Promise<T>;
}

/** Modal create/edit de sede de la contraparte (MVP WorkplaceForm, sin Delegaciones). */
export default function CommercialLinkWorkplaceDialog({
    baseUrl,
    open,
    onOpenChange,
    workplace,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const isEdit = workplace !== null;
    const [countries, setCountries] = useState<GeoOption[]>([]);
    const [editDetail, setEditDetail] = useState<Props['workplace']>(workplace);

    useEffect(() => {
        if (!open) {
            return;
        }

        let cancelled = false;
        fetchJson<GeoOption[]>('/admin/companies/workplaces/geo/countries')
            .then((rows) => {
                if (!cancelled) {
                    setCountries(rows);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setCountries([]);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [open]);

    useEffect(() => {
        if (!open || workplace === null) {
            setEditDetail(workplace);
            return;
        }

        // La fila del ServerTable no trae address/geo; el Resource del table sí puede
        // incluirlos vía WorkplaceResource — usamos la fila y refetch no es necesario
        // si through Resource ya los expone. Fallback: mismos campos de la fila.
        setEditDetail(workplace);
    }, [open, workplace]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? t('editar_centro_trabajo') : t('nuevo_centro_trabajo')}
                    </DialogTitle>
                </DialogHeader>

                {open ? (
                    <WorkplaceForm
                        key={isEdit ? `edit-${workplace.id}` : 'create'}
                        mode={isEdit ? 'edit' : 'create'}
                        method={isEdit ? 'put' : 'post'}
                        submitUrl={isEdit ? `${baseUrl}/${workplace.id}` : baseUrl}
                        countries={countries}
                        variant="modal"
                        defaultFeatured
                        onCancel={() => onOpenChange(false)}
                        onSuccess={() => {
                            onOpenChange(false);
                            onSaved();
                        }}
                        initial={
                            editDetail
                                ? {
                                      name: editDetail.name,
                                      address: editDetail.address ?? null,
                                      cp: editDetail.cp,
                                      town_id: editDetail.town_id ?? null,
                                      country_id: editDetail.country_id ?? null,
                                      province_id: editDetail.province_id ?? null,
                                      featured: editDetail.featured,
                                      status: editDetail.status,
                                  }
                                : undefined
                        }
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
