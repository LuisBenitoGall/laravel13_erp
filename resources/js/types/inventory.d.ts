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
    created_at?: string | null;
    updated_at?: string | null;
}

export type GeoOption = { id: number; name: string };
