import { router } from '@inertiajs/react';
import { Bell, Pencil } from 'lucide-react';
import { useCallback, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import ServerTable, { type ColumnDef, type RowAction } from '@/Components/Table/ServerTable';
import type { CommercialLinkUserRow } from '@/types/admin';

type Props = {
    /** `/admin/companies/customers/{id}/users` o `/admin/companies/providers/{id}/users`. */
    baseUrl: string;
    /** Preferencias Tabulator por circuito + id de vínculo CP (no compartir clientes↔proveedores). */
    persistKey: string;
    /** Cambia para forzar recarga del ServerTable (alta/edición desde el modal). */
    refreshKey: number;
    onRefresh: () => void;
    onEdit: (row: CommercialLinkUserRow) => void;
    /** Contraparte tutelada por la sesión + update del circuito (`can.manage_users`). */
    canManage: boolean;
};

/** Tab Usuarios del vínculo comercial: contactos de la Company contraparte. */
export default function CommercialLinkUsersPanel({
    baseUrl,
    persistKey,
    refreshKey,
    onRefresh,
    onEdit,
    canManage,
}: Props) {
    const { t } = useTranslation();

    const toastFirstError = useCallback((errors: Record<string, string>): void => {
        const message = Object.values(errors)[0];
        if (message) {
            toast.error(String(message));
        }
    }, []);

    const columns = useMemo<ColumnDef[]>(
        () => [
            {
                title: t('nombre_apellidos'),
                field: 'full_name',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('cargo'),
                field: 'position',
                widthGrow: 1,
                headerFilterKind: 'string',
            },
            {
                title: t('email'),
                field: 'email',
                widthGrow: 2,
                headerFilterKind: 'string',
            },
            {
                title: t('telefonos'),
                field: 'phones',
                widthGrow: 2,
                headerSort: false,
            },
        ],
        [t],
    );

    // useCallback: identidad estable; si rowActions cambia, ServerTable recrea Tabulator.
    const rowActions = useCallback(
        (): Array<RowAction<CommercialLinkUserRow> | false> => [
            {
                id: 'notify',
                icon: Bell,
                labelKey: 'enviar_notificacion',
                onClick: () => {
                    toast.info(t('notificacion_mascara'));
                },
            },
            canManage && {
                id: 'edit',
                icon: Pencil,
                labelKey: 'editar',
                onClick: (current) => onEdit(current),
            },
            canManage && {
                id: 'delete',
                labelKey: 'eliminar',
                variant: 'danger',
                confirm: {
                    titleKey: 'confirmar_desvincular_usuario',
                    descriptionKey: 'desvincular_usuario_conserva_ayuda',
                },
                onClick: (current) => {
                    router.delete(`${baseUrl}/${current.id}`, {
                        preserveScroll: true,
                        preserveState: true,
                        onSuccess: onRefresh,
                        onError: toastFirstError,
                    });
                },
            },
        ],
        [baseUrl, canManage, onEdit, onRefresh, t, toastFirstError],
    );

    return (
        <ServerTable<CommercialLinkUserRow>
            key={refreshKey}
            endpoint={`${baseUrl}/table`}
            columns={columns}
            persistKey={persistKey}
            exportable={false}
            rowActions={rowActions}
        />
    );
}
