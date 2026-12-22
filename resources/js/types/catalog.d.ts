import type { NumberingPatternLimits, NumberingPatternRow, NumberingPatternStatus } from './numbering';

export type ProductType = 'physical' | 'service';
export type ProductStatus = 'active' | 'inactive';
export type FamilyStatus = 'active' | 'inactive';

export interface ProductRow {
    id: number;
    name: string;
    type: ProductType;
    status: ProductStatus;
    ref?: string | null;
    manual_ref?: string | null;
    numbering_pattern_id?: number | null;
    family_id?: number | null;
    moq?: string;
    sale_increment?: string;
    stock_management?: boolean;
    batch_management?: boolean;
    category_ids?: number[];
    tag_ids?: number[];
    created_at?: string | null;
    updated_at?: string | null;
}

export interface ClassificationOption {
    value: string;
    label: string;
    /** Profundidad en árbol (p. ej. categorías); 0 = raíz. */
    depth?: number;
}

export interface FamilyRow {
    id: number;
    name: string;
    slug: string;
    status: FamilyStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export type CategoryStatus = 'active' | 'inactive';

export interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    status: CategoryStatus;
    parent_id: number | null;
    parent_name?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface CategoryParentOption {
    value: string;
    label: string;
}

export type TagStatus = 'active' | 'inactive';

export interface TagRow {
    id: number;
    name: string;
    slug: string;
    status: TagStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export type TariffStatus = 'active' | 'inactive';

export interface TariffRow {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    discount_rate: string | null;
    status: TariffStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export type ProfitMarginStatus = 'active' | 'inactive';

export interface ProfitMarginRow {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    margin_rate: string | null;
    status: ProfitMarginStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export type { NumberingSegment, NumberingSegmentType } from './numbering';

export type ProductPatternStatus = NumberingPatternStatus;

export type ProductPatternRow = NumberingPatternRow;

export type ProductPatternLimits = NumberingPatternLimits;

export interface ProductImageItem {
    id: number;
    url: string;
    featured: boolean;
    public: boolean;
}

export interface ProductDocItem {
    id: number;
    original_name: string;
    mime: string;
    size_bytes: number;
    public: boolean;
    download_url: string;
    created_at: string | null;
}

export type ProductPriceStatus = 'current' | 'superseded';

export interface ProductPriceCurrency {
    id: number;
    code: string | null;
    symbol: string | null;
}

export interface ProductPriceItem {
    id: number;
    reference_cost: string;
    base_sale_price: string;
    status: ProductPriceStatus;
    currency: ProductPriceCurrency | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface PremiumProductRow {
    id: number;
    product_id: number;
    product_ref: string | null;
    product_name: string;
    discount_rate?: string;
    margin_rate?: string;
}

export interface ProductPremiumMasterRow {
    id: number;
    name: string;
    status: string;
    master_rate: string;
    rate: string;
    is_premium: boolean;
}
