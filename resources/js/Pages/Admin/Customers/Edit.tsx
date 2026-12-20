import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import type { SelectOption } from '@/Components/Form';
import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import type { ViewAction } from '@/Components/ViewActionBar';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type { WorkplaceRow } from '@/Pages/Admin/Workplaces/Index';
import type {
    CommercialLinkCodes,
    CommercialLinkUserRow,
    CustomerProviderProfitMarginRow,
    CustomerProviderTariffRow,
    WorksiteRow,
} from '@/types/admin';

import CommercialLinkGeneral from './components/CommercialLinkGeneral';
import CommercialLinkUserDialog from './components/CommercialLinkUserDialog';
import CommercialLinkUsersPanel from './components/CommercialLinkUsersPanel';
import CommercialLinkWorkplaceDialog from './components/CommercialLinkWorkplaceDialog';
import CommercialLinkWorkplacesPanel from './components/CommercialLinkWorkplacesPanel';
import CommercialLinkWorksiteDialog from './components/CommercialLinkWorksiteDialog';
import CommercialLinkWorksitesTab from './components/CommercialLinkWorksitesTab';
import CustomerProfitMarginsPanel from './components/CustomerProfitMarginsPanel';
import CustomerTariffsPanel from './components/CustomerTariffsPanel';

type WorkplaceDialogRow = WorkplaceRow & {
    address?: string | null;
    country_id?: number | null;
    province_id?: number | null;
    town_id?: number | null;
};

type PricingMode = 'none' | 'discount' | 'margin';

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
        pricing_mode: PricingMode;
        created_at?: string | null;
        updated_at?: string | null;
    };
    codes: CommercialLinkCodes;
    pattern_options: SelectOption[];
    assigned_tariffs?: CustomerProviderTariffRow[];
    tariff_options?: SelectOption[];
    assigned_profit_margins?: CustomerProviderProfitMarginRow[];
    profit_margin_options?: SelectOption[];
    can: {
        delete: boolean;
        manage_users: boolean;
        manage_workplaces: boolean;
        create_worksites: boolean;
        manage_worksites: boolean;
        manage_tariffs: boolean;
        manage_profit_margins: boolean;
    };
};

type ContactDialogState = {
    session: number;
    open: boolean;
    contact: CommercialLinkUserRow | null;
};

type WorkplaceDialogState = {
    session: number;
    open: boolean;
    workplace: WorkplaceDialogRow | null;
};

type WorksiteDialogState = {
    session: number;
    open: boolean;
    worksite: WorksiteRow | null;
};

export default function Edit({
    customer,
    codes,
    pattern_options = [],
    assigned_tariffs = [],
    tariff_options = [],
    assigned_profit_margins = [],
    profit_margin_options = [],
    can,
}: Props) {
    const { i18n } = useTranslation();
    const usersUrl = `/admin/companies/customers/${customer.id}/users`;
    const workplacesUrl = `/admin/companies/customers/${customer.id}/workplaces`;
    const worksitesUrl = `/admin/companies/customers/${customer.id}/worksites`;
    const tariffsUrl = `/admin/companies/customers/${customer.id}/tariffs`;
    const profitMarginsUrl = `/admin/companies/customers/${customer.id}/profit-margins`;
    const pricingModeUrl = `/admin/companies/customers/${customer.id}`;
    const [activeTab, setActiveTab] = useState('general');
    const [usersTableKey, setUsersTableKey] = useState(0);
    const [workplacesTableKey, setWorkplacesTableKey] = useState(0);
    const [worksitesTableKey, setWorksitesTableKey] = useState(0);
    const [dialog, setDialog] = useState<ContactDialogState>({
        session: 0,
        open: false,
        contact: null,
    });
    const [workplaceDialog, setWorkplaceDialog] = useState<WorkplaceDialogState>({
        session: 0,
        open: false,
        workplace: null,
    });
    const [worksiteDialog, setWorksiteDialog] = useState<WorksiteDialogState>({
        session: 0,
        open: false,
        worksite: null,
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

    const refreshWorkplaces = useCallback(() => {
        setWorkplacesTableKey((key) => key + 1);
    }, []);

    const refreshWorksites = useCallback(() => {
        setWorksitesTableKey((key) => key + 1);
    }, []);

    const openContactDialog = useCallback((contact: CommercialLinkUserRow | null) => {
        setDialog((current) => ({ session: current.session + 1, open: true, contact }));
    }, []);

    const openWorkplaceDialog = useCallback((workplace: WorkplaceDialogRow | null) => {
        setWorkplaceDialog((current) => ({
            session: current.session + 1,
            open: true,
            workplace,
        }));
    }, []);

    const openWorksiteDialog = useCallback((worksite: WorksiteRow | null) => {
        setWorksiteDialog((current) => ({
            session: current.session + 1,
            open: true,
            worksite,
        }));
    }, []);

    const tabs = useMemo(() => {
        const items = [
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
                        pricingMode={customer.pricing_mode}
                        pricingModeSubmitUrl={pricingModeUrl}
                        canManagePricingMode={can.manage_tariffs || can.manage_profit_margins}
                    />
                ),
            },
        ];

        if (customer.pricing_mode === 'discount') {
            items.push({
                id: 'tariffs',
                labelKey: 'tarifas',
                panel: (
                    <CustomerTariffsPanel
                        baseUrl={tariffsUrl}
                        assignedTariffs={assigned_tariffs}
                        tariffOptions={tariff_options}
                        canManage={can.manage_tariffs}
                    />
                ),
            });
        }

        if (customer.pricing_mode === 'margin') {
            items.push({
                id: 'profit-margins',
                labelKey: 'margenes_beneficio',
                panel: (
                    <CustomerProfitMarginsPanel
                        baseUrl={profitMarginsUrl}
                        assignedProfitMargins={assigned_profit_margins}
                        profitMarginOptions={profit_margin_options}
                        canManage={can.manage_profit_margins}
                    />
                ),
            });
        }

        items.push(
            {
                id: 'workplaces',
                labelKey: 'centros_de_trabajo',
                panel: (
                    <CommercialLinkWorkplacesPanel
                        baseUrl={workplacesUrl}
                        persistKey={`admin.customers.${customer.id}.workplaces`}
                        refreshKey={workplacesTableKey}
                        onRefresh={refreshWorkplaces}
                        onEdit={openWorkplaceDialog}
                        canManage={can.manage_workplaces}
                    />
                ),
            },
            {
                id: 'worksites',
                labelKey: 'centros_de_coste',
                panel: (
                    <CommercialLinkWorksitesTab
                        baseUrl={worksitesUrl}
                        persistKey={`admin.customers.${customer.id}.worksites`}
                        refreshKey={worksitesTableKey}
                        onRefresh={refreshWorksites}
                        onEditWorksite={openWorksiteDialog}
                        canCreate={can.create_worksites}
                        canManage={can.manage_worksites}
                        pricingMode={customer.pricing_mode}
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
        );

        return items;
    }, [
        assigned_profit_margins,
        assigned_tariffs,
        can.create_worksites,
        can.manage_profit_margins,
        can.manage_tariffs,
        can.manage_users,
        can.manage_workplaces,
        can.manage_worksites,
        codes,
        customer.b2b,
        customer.b2c,
        customer.customer_is_tutored,
        customer.customer_name,
        customer.customer_nif,
        customer.customer_tradename,
        customer.id,
        customer.pricing_mode,
        openContactDialog,
        openWorkplaceDialog,
        openWorksiteDialog,
        pattern_options,
        pricingModeUrl,
        profitMarginsUrl,
        profit_margin_options,
        refreshUsers,
        refreshWorkplaces,
        refreshWorksites,
        tariff_options,
        tariffsUrl,
        usersTableKey,
        usersUrl,
        workplacesTableKey,
        workplacesUrl,
        worksitesTableKey,
        worksitesUrl,
    ]);

    useEffect(() => {
        if (!tabs.some((tab) => tab.id === activeTab)) {
            setActiveTab('general');
        }
    }, [activeTab, tabs]);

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
        ...(can.manage_workplaces
            ? [
                  {
                      type: 'button' as const,
                      labelKey: 'nuevo_centro_trabajo',
                      icon: Plus,
                      onClick: () => openWorkplaceDialog(null),
                  },
              ]
            : []),
        ...(can.create_worksites
            ? [
                  {
                      type: 'button' as const,
                      labelKey: 'nuevo_centro_coste',
                      icon: Plus,
                      onClick: () => openWorksiteDialog(null),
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
                tabs={tabs}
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

            {workplaceDialog.session > 0 ? (
                <CommercialLinkWorkplaceDialog
                    key={workplaceDialog.session}
                    baseUrl={workplacesUrl}
                    open={workplaceDialog.open}
                    onOpenChange={(open) =>
                        setWorkplaceDialog((current) => ({ ...current, open }))
                    }
                    workplace={workplaceDialog.workplace}
                    onSaved={refreshWorkplaces}
                />
            ) : null}

            {worksiteDialog.session > 0 ? (
                <CommercialLinkWorksiteDialog
                    key={worksiteDialog.session}
                    baseUrl={worksitesUrl}
                    open={worksiteDialog.open}
                    onOpenChange={(open) => setWorksiteDialog((current) => ({ ...current, open }))}
                    worksite={worksiteDialog.worksite}
                    onSaved={refreshWorksites}
                />
            ) : null}
        </AppLayout>
    );
}
