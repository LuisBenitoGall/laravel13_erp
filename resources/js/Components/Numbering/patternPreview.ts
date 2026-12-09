import type { NumberingSegment } from '@/types/numbering';

/**
 * Ejemplo del patrón con secuencia ficticia 1 (mismo render que
 * NumberingPatternFormatter::preview; la emisión real usa el contador).
 */
export function patternPreview(
    segments: Array<Pick<NumberingSegment, 'type'> & { value?: string; width?: number | string }>,
    year: number = new Date().getFullYear(),
): string {
    return segments
        .map((segment) => {
            switch (segment.type) {
                case 'text':
                    return segment.value ?? '';
                case 'digits': {
                    const width = Number(segment.width);

                    return Number.isInteger(width) && width >= 1 ? '1'.padStart(width, '0') : '';
                }
                case 'year':
                    return String(year);
                default:
                    return '';
            }
        })
        .join('');
}
