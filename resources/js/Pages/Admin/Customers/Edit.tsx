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
import type { CommercialLinkCodes, CommercialLinkUserRow } from '@/types/admin';

import CommercialLinkGeneral from './components/CommercialLinkGeneral';
import CommercialLinkUserDialog from './components/CommercialLinkUserDialog';
import CommercialLinkUsersPanel from './components/CommercialLinkUsersPanel';

type Props = {
    customer: {
        id: number;
        customer_id: number;
        customer_name: string | null;
        customer_tradename: string | null;
        customer_nif: string | null;
        customer_is_tutored: boolean | null;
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

export default function Edit({ customer, codes, pattern_options = [], can }: Props) {
    const { i18n } = useTranslation();
    const usersUrl = `/admin/companies/customers/${customer.id}/users`;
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
                created_at: formatDate(customer.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(customer.updated_at ?? null, i18n.language) || undefined,
            }),
        [customer.created_at, customer.updated_at, i18n.language],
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
                          router.delete(`/admin/companies/customers/${customer.id}`);
                      },
                  },
              ]
            : []),
    ];

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'clientes',
                suboptionKey: 'editar',
                optionHref: '/admin/companies/customers',
            }}
            backHref="/admin/companies/customers"
            actions={actions}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_cliente_comercial"
                        titleParams={{ name: customer.customer_name ?? '' }}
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
                                name={customer.customer_name}
                                tradename={customer.customer_tradename}
                                nif={customer.customer_nif}
                                isTutored={customer.customer_is_tutored === true}
                                b2b={customer.b2b}
                                b2c={customer.b2c}
                                codesSubmitUrl={`/admin/companies/customers/${customer.id}/codes`}
                                ownSide="customer"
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
                                persistKey={`admin.customers.${customer.id}.users`}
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
