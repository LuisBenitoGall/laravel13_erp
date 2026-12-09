import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import type { SelectOption } from '@/Components/Form';
import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import CommercialLinkGeneral from '@/Pages/Admin/Customers/components/CommercialLinkGeneral';
import CommercialLinkUserDialog from '@/Pages/Admin/Customers/components/CommercialLinkUserDialog';
import CommercialLinkUsersPanel from '@/Pages/Admin/Customers/components/CommercialLinkUsersPanel';
import type { CommercialLinkCodes, CommercialLinkUserRow } from '@/types/admin';

type Props = {
    provider: {
        id: number;
        provider_id: number;
        provider_name: string | null;
        provider_nif: string | null;
        provider_tradename: string | null;
        provider_is_tutored: boolean | null;
        b2b: boolean;
        b2c: boolean;
        created_at?: string | null;
        updated_at?: string | null;
    };
    codes: CommercialLinkCodes;
    pattern_options: SelectOption[];
    can: { delete: boolean; manage_users: boolean };
};

type ContactDialogState = {
    /** Remonta el modal en cada apertura para reiniciar el form. */
    session: number;
    open: boolean;
    contact: CommercialLinkUserRow | null;
};

export default function Edit({ provider, codes, pattern_options = [], can }: Props) {
    const { i18n } = useTranslation();
    const usersUrl = `/admin/companies/providers/${provider.id}/users`;
    const [activeTab, setActiveTab] = useState('general');
    const [usersTableKey, setUsersTableKey] = useState(0);
    const [dialog, setDialog] = useState<ContactDialogState>({
        session: 0,
        open: false,
        contact: null,
    });

    const summaryFields = useMemo(
        () =>
            auditRecordSummaryFields({
                created_at: formatDate(provider.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(provider.updated_at ?? null, i18n.language) || undefined,
            }),
        [provider.created_at, provider.updated_at, i18n.language],
    );

    const refreshUsers = useCallback(() => {
        setUsersTableKey((key) => key + 1);
    }, []);

    const openContactDialog = useCallback((contact: CommercialLinkUserRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, contact }));
    }, []);

    const actions: ViewAction[] = [
        ...(can.manage_users
            ? [
                  {
                      type: 'button' as const,
                      labelKey: 'usuario_nuevo',
                      icon: Plus,
                      onClick: () => openContactDialog(null),
                  },
              ]
            : []),
        ...(can.delete
            ? [
                  {
                      type: 'delete' as const,
                      onConfirm: () => {
                          router.delete(`/admin/companies/providers/${provider.id}`);
                      },
                  },
              ]
            : []),
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'proveedores',
                suboptionKey: 'editar',
                optionHref: '/admin/companies/providers',
            }}
            backHref="/admin/companies/providers"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_proveedor"
                        titleParams={{ name: provider.provider_name ?? '' }}
                        fields={summaryFields}
                    />
                }
                activeTab={activeTab}
                onTabChange={setActiveTab}
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <CommercialLinkGeneral
                                name={provider.provider_name}
                                tradename={provider.provider_tradename}
                                nif={provider.provider_nif}
                                isTutored={provider.provider_is_tutored === true}
                                b2b={provider.b2b}
                                b2c={provider.b2c}
                                codesSubmitUrl={`/admin/companies/providers/${provider.id}/codes`}
                                ownSide="provider"
                                codes={codes}
                                patternOptions={pattern_options}
                            />
                        ),
                    },
                    {
                        id: 'users',
                        labelKey: 'usuarios',
                        panel: (
                            <CommercialLinkUsersPanel
                                baseUrl={usersUrl}
                                persistKey={`admin.providers.${provider.id}.users`}
                                refreshKey={usersTableKey}
                                onRefresh={refreshUsers}
                                onEdit={openContactDialog}
                                canManage={can.manage_users}
                            />
                        ),
                    },
                ]}
            />

            {dialog.session > 0 ? (
                <CommercialLinkUserDialog
                    key={dialog.session}
                    baseUrl={usersUrl}
                    open={dialog.open}
                    onOpenChange={(open) => setDialog((current) => ({ ...current, open }))}
                    contact={dialog.contact}
                    onSaved={refreshUsers}
                />
            ) : null}
        </AppLayout>
    );
}
