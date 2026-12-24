export interface ModuleRow {
    id: number;
    name: string;
    slug: string;
    label_text: string;
    level: string;
    status: string;
    color: string;
    icon: string;
    created_at: string | null;
}

export interface FunctionalityRow {
    id: number;
    name: string;
    slug: string;
    label: Record<string, string>;
    label_text: string;
    status: string;
    module_id: number;
}

export interface CountryRow {
    id: number;
    name: string;
    slug: string | null;
    code: string | null;
    alfa2: string | null;
    alfa3: string | null;
    flag: string | null;
    status: string;
    provinces_count?: number;
}

export interface CurrencyRow {
    id: number;
    name: string;
    slug: string | null;
    code: string | null;
    number: string | null;
    symbol: string | null;
    status: string;
}

export interface ExchangeRateRow {
    id: number;
    currency_a_id: number;
    currency_b_id: number;
    code_a: string | null;
    code_b: string | null;
    pair_label: string;
    rate_ab: string | null;
    rate_ba: string | null;
}

export interface UnitRow {
    id: number;
    name: string;
    slug: string | null;
    symbol: string | null;
    status: string;
    is_default: boolean;
}

export interface StockMovementRow {
    id: number;
    acronym: string;
    name: string;
    sign: string;
    status: string;
}

export interface AccountRow {
    id: number;
    name: string;
    slug: string | null;
    description: string | null;
    rate: string | number;
    duration: number | null;
    status: string;
    is_default: boolean;
}

export interface SectorRow {
    id: number;
    name: string;
    names: Record<string, string>;
    slug: string;
    status: string;
}

export interface VatTypeCountryOption {
    id: number;
    name: string;
    status: string;
}

export interface VatTypeRow {
    id: number;
    country_id: number;
    country?: { id: number; name: string } | null;
    name: string;
    rate: string;
    equivalence_surcharge: string | null;
    status: string;
}

export interface AccountingAccountTypeRow {
    id: number;
    autoreference: number;
    code: string | null;
    name: string | null;
    mode: string | null;
    level: number;
}

export interface AccountingAccountTypeTreeNode {
    id: number;
    code: string | null;
    name: string | null;
    mode: string | null;
    level: number;
    children: AccountingAccountTypeTreeNode[];
}

export interface ProvinceRow {
    id: number;
    name: string;
    slug: string | null;
    country_id: number;
    status: string;
    towns_count?: number;
}

export interface TownRow {
    id: number;
    name: string;
    slug: string | null;
    province_id: number;
    status: string;
}

export type Company = {
    id: number;
    name: string;
    slug: string;
    tradename: string | null;
    nif: string | null;
    status: string;
    logo: string | null;
    logo_url?: string | null;
    excerpt?: Record<string, string | null>;
    description?: Record<string, string | null>;
    created_at?: string | null;
    updated_at?: string | null;
};

export type WorkplaceRow = {
    id: number;
    name: string;
    slug: string;
    address: string | null;
    cp: string | null;
    town_id: number | null;
    town_name?: string | null;
    province_id?: number | null;
    province_name?: string | null;
    country_id?: number | null;
    country_name?: string | null;
    featured: boolean;
    status: string;
    created_at?: string | null;
    updated_at?: string | null;
};

/** `WorksiteResource`: centro de coste Company-owned (sin rates en fila). */
export type WorksiteRow = {
    id: number;
    name: string;
    slug: string;
    billing_center: boolean;
    status: 'active' | 'inactive';
    created_at?: string | null;
    updated_at?: string | null;
    created_by_name?: string | null;
    updated_by_name?: string | null;
};

/** `WorksiteLocationResource`: dirección (N) de un centro de coste. */
export type WorksiteLocationRow = {
    id: number;
    worksite_id: number;
    address: string;
    cp: string | null;
    town_id: number | null;
    town_name?: string | null;
    province_id?: number | null;
    province_name?: string | null;
    country_id?: number | null;
    country_name?: string | null;
    featured: boolean;
    status: 'active' | 'inactive';
    created_at?: string | null;
    updated_at?: string | null;
};

/** `CommercialLinkUserResource`: contacto de la Company contraparte (tab Usuarios Cliente/Proveedor). */
export type CustomerProviderTariffRow = {
    id: number;
    customer_provider_id: number;
    tariff_id: number;
    is_default: boolean;
    tariff_name?: string | null;
    discount_rate?: string | null;
    tariff_status?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type CustomerProviderProfitMarginRow = {
    id: number;
    customer_provider_id: number;
    profit_margin_id: number;
    is_default: boolean;
    profit_margin_name?: string | null;
    margin_rate?: string | null;
    profit_margin_status?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type WorksiteProviderTariffRow = {
    id: number;
    worksite_id: number;
    provider_id: number;
    tariff_id: number;
    is_default: boolean;
    tariff_name?: string | null;
    discount_rate?: string | null;
    tariff_status?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type WorksiteProviderProfitMarginRow = {
    id: number;
    worksite_id: number;
    provider_id: number;
    profit_margin_id: number;
    is_default: boolean;
    profit_margin_name?: string | null;
    margin_rate?: string | null;
    profit_margin_status?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
};

export type CommercialLinkUserRow = {
    id: number;
    name: string;
    surname: string | null;
    full_name: string;
    position: string | null;
    email: string;
    /** Todos los teléfonos del User (principal primero), separados por coma. */
    phones: string;
};

/** Mitad de códigos de un vínculo `customer_providers` (`CommercialLinkCodesResource`). */
export type CommercialLinkCodeSideData = {
    code: string | null;
    legacy_code: string | null;
    /** Con FK de patrón: código emitido, RO. */
    emitted: boolean;
    /** Solo si el patrón es de la company de sesión. */
    pattern_name: string | null;
    effective_code: string;
};

export type CommercialLinkCodes = {
    customer: CommercialLinkCodeSideData;
    provider: CommercialLinkCodeSideData;
};

export interface BankRow {
    id: number;
    name: string;
    slug: string | null;
    tradename: string | null;
    lei: string | null;
    eu_code: string | null;
    supervisor_code: string | null;
    swift: string | null;
    swift_source: string | null;
    swift_updated_at: string | null;
    status: string;
}
