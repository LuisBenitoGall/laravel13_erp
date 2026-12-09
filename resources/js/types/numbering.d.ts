export type NumberingPatternStatus = 'active' | 'inactive';

export type NumberingSegmentType = 'text' | 'digits' | 'year';

export interface NumberingSegment {
    type: NumberingSegmentType;
    value?: string;
    width?: number;
}

/** Fila / ficha de `NumberingPattern` (cualquier doc_type). */
export interface NumberingPatternRow {
    id: number;
    name: string;
    slug: string;
    segments: NumberingSegment[];
    preview: string;
    is_default: boolean;
    status: NumberingPatternStatus;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface NumberingPatternLimits {
    max_segments: number;
    max_text_length: number;
    max_digits_width: number;
}
