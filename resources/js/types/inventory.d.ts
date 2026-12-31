export type StoreType = 'regular' | 'incident' | 'internal_consumption';
export type StoreStatus = 'active' | 'inactive';

export interface StoreRow {
    id: number;
    name: string;
    slug: string;
    type: StoreType;
    featured: boolean;
    status: StoreStatus;
    address: string | null;
    cp: string | null;
    town_id: number | null;
    town_name?: string | null;
    province_id?: number | null;
    province_name?: string | null;
    country_id?: number | null;
    country_name?: string | null;
    length_m: string | null;
    width_m: string | null;
    height_m: string | null;
    usable_volume: string | null;
    usable_volume_manual: boolean;
    has_map: boolean;
    created_at?: string | null;
    updated_at?: string | null;
}

export type StoreBinStatus = 'active' | 'inactive';

export type StoreMapSegment = 'aisle' | 'rack' | 'level' | 'slot';

export interface StoreZoneRow {
    id: number;
    store_id: number;
    code: string;
    name: string;
    template: { separator: string; segments: StoreMapSegment[] };
    segments: StoreMapSegment[];
    has_bins: boolean;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface StoreBinRow {
    id: number;
    store_id: number;
    store_zone_id: number;
    code: string;
    status: StoreBinStatus;
    quantity: string;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface InventoryRow {
    id: number;
    product_id: number;
    product_name: string | null;
    store_id: number;
    store_name: string | null;
    quantity: string;
    unit_id: number;
    unit_name: string | null;
}

export interface InventoryBinRow {
    id: number;
    code: string;
    quantity: string;
}

export interface InventoryHistoryRow {
    id: number;
    created_at: string | null;
    store_id: number;
    store_name: string | null;
    stock_movement_id: number;
    movement_name: string | null;
    quantity: string;
    result: string;
    bin_code: string | null;
}

export interface InventoryProductOption {
    id: number;
    name: string;
    ref?: string | null;
    manual_ref?: string | null;
    unit_name: string | null;
    batch_management?: boolean;
}

export interface LotProductRow {
    id: number;
    product_name: string | null;
    product_ref: string | null;
    lots_count: number;
}

export interface LotLocation {
    store_id: number;
    store_name: string;
    balance: string;
}

export interface LotSubline {
    id: number;
    code: string;
    created_at: string | null;
    balance: string;
    locations: LotLocation[];
    can_delete: boolean;
}

export interface LotProductOption {
    id: number;
    name: string;
    ref: string | null;
}

export interface InventoryLotOption {
    id: number;
    code: string;
}

export interface InventoryDeskStore {
    id: number;
    name: string;
    has_map: boolean;
    quantity: string;
}

export interface InventoryRecentMovement {
    id: number;
    product_name: string | null;
    movement_name: string | null;
    quantity: string;
    store_name: string | null;
}

export interface InventoryMovementOption {
    id: number;
    acronym: string;
    name: string;
    sign: 's' | 'r' | 'x' | 'y';
}

export interface InventoryStoreOption {
    id: number;
    name: string;
    has_map: boolean;
}

export interface InventoryBinOption {
    id: number;
    code: string;
}

export interface StoreStockRow {
    id: number;
    product_id: number;
    product_name: string | null;
    store_bin_id: number | null;
    bin_code: string | null;
    quantity: string;
    unit_name: string | null;
}

export type GeoOption = { id: number; name: string };
