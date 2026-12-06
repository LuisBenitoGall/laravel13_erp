/**
 * Formatos de fecha por locale de sesión (R-FE-04).
 * Ampliar este mapa al añadir idiomas; fallback = es.
 */
export const DATE_FORMATS: Record<string, string> = {
    es: 'dd/mm/yyyy',
    ca: 'dd/mm/yyyy',
    en: 'yyyy/mm/dd',
};

export function dateFormatForLocale(locale: string | undefined | null): string {
    const key = (locale ?? 'es').split('-')[0]?.toLowerCase() ?? 'es';

    return DATE_FORMATS[key] ?? DATE_FORMATS.es;
}

/** Formatea una fecha ISO/Date según el patrón del locale. */
export function formatDate(
    value: string | Date | null | undefined,
    locale: string | undefined | null = 'es',
): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const date = value instanceof Date ? value : new Date(String(value));

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    const pattern = dateFormatForLocale(locale);
    const dd = String(date.getDate()).padStart(2, '0');
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const yyyy = String(date.getFullYear());

    return pattern.replace('dd', dd).replace('mm', mm).replace('yyyy', yyyy);
}

/** Fecha + hora local `HH:ii:ss` según el patrón de fecha del locale (R-FE-04). */
export function formatDateTime(
    value: string | Date | null | undefined,
    locale: string | undefined | null = 'es',
): string {
    const datePart = formatDate(value, locale);

    if (datePart === '') {
        return '';
    }

    const date = value instanceof Date ? value : new Date(String(value));

    if (Number.isNaN(date.getTime())) {
        return datePart;
    }

    const hh = String(date.getHours()).padStart(2, '0');
    const ii = String(date.getMinutes()).padStart(2, '0');
    const ss = String(date.getSeconds()).padStart(2, '0');

    return `${datePart} ${hh}:${ii}:${ss}`;
}

/**
 * Formatea un importe/decimal según locale (R-FE-04).
 * `decimals` fija fracción mínima y máxima (venta 3 / coste 4 / contable 2).
 */
export function formatDecimal(
    value: string | number | null | undefined,
    decimals: number,
    locale: string | undefined | null = 'es',
): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const asString = String(value).trim().replace(',', '.');
    const numeric = Number(asString);

    if (Number.isNaN(numeric)) {
        return String(value);
    }

    const lang = (locale ?? 'es').split('-')[0]?.toLowerCase() ?? 'es';
    const intlLocale = lang === 'en' ? 'en-GB' : lang === 'ca' ? 'ca-ES' : 'es-ES';

    return new Intl.NumberFormat(intlLocale, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(numeric);
}

export function formatPhoneDisplay(value: string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const trimmed = value.trim();
    const hasPlus = trimmed.startsWith('+');
    const digits = trimmed.replace(/\D/g, '');

    if (digits.length === 0) {
        return trimmed;
    }

    const groups: string[] = [];
    let rest = digits;

    while (rest.length > 3) {
        groups.unshift(rest.slice(-3));
        rest = rest.slice(0, -3);
    }

    if (rest.length > 0) {
        groups.unshift(rest);
    }

    const spaced = groups.join(' ');

    return hasPlus ? `+${spaced}` : spaced;
}
