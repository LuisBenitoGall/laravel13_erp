import { useTranslation } from 'react-i18next';

import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import WorksiteForm from '@/Pages/Admin/Worksites/components/WorksiteForm';
import type { WorksiteRow } from '@/types/admin';

type Props = {
    baseUrl: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    worksite: WorksiteRow | null;
    onSaved: () => void;
};

/** Modal create/edit de CC de la contraparte (MVP WorksiteForm; create fuerza Active). */
export default function CommercialLinkWorksiteDialog({
    baseUrl,
    open,
    onOpenChange,
    worksite,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const isEdit = worksite !== null;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] max-w-lg overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? t('editar_centro_coste') : t('nuevo_centro_coste')}
                    </DialogTitle>
                </DialogHeader>

                {open ? (
                    <WorksiteForm
                        key={isEdit ? `edit-${worksite.id}` : 'create'}
                        mode={isEdit ? 'edit' : 'create'}
                        method={isEdit ? 'put' : 'post'}
                        submitUrl={isEdit ? `${baseUrl}/${worksite.id}` : baseUrl}
                        variant="modal"
                        forceActiveOnCreate
                        onCancel={() => onOpenChange(false)}
                        onSuccess={() => {
                            onOpenChange(false);
                            onSaved();
                        }}
                        initial={
                            worksite
                                ? {
                                      name: worksite.name,
                                      billing_center: worksite.billing_center,
                                      status: worksite.status,
                                  }
                                : undefined
                        }
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
