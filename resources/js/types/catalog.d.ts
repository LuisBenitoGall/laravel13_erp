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

export type ProductPatternStatus = 'active' | 'inactive';

export type NumberingSegmentType = 'text' | 'digits' | 'year';

export interface NumberingSegment {
    type: NumberingSegmentType;
    value?: string;
    width?: number;
}

export interface ProductPatternRow {
    id: number;
    name: string;
    slug: string;
    segments: NumberingSegment[];
    preview: string;
    is_default: boolean;
    status: ProductPatternStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface ProductPatternLimits {
    max_segments: number;
    max_text_length: number;
    max_digits_width: number;
}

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
