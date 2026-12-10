/**
 * Deriva el code HelpTip de cabecera: `{functionality}.{index|create|edit}`.
 * @see docs/standards/frontend.md (HelpTip de página)
 */

export type PageHelpBreadcrumbInput = {
    optionHref?: string | null;
    suboptionKey?: string | null;
    /** Override explícito; prevalece sobre el derive. */
    helpCode?: string | null;
};

export type PageHelpVista = 'index' | 'create' | 'edit';

/** Último segmento de path de `optionHref` (slug de functionality). */
export function functionalityFromOptionHref(optionHref: string | null | undefined): string | null {
    if (optionHref === null || optionHref === undefined) {
        return null;
    }

    const trimmed = optionHref.trim();
    if (trimmed === '' || trimmed === '/') {
        return null;
    }

    const withoutQuery = trimmed.split(/[?#]/, 1)[0] ?? trimmed;
    const segments = withoutQuery.split('/').filter((segment) => segment !== '');
    const last = segments.at(-1);

    if (!last || last.trim() === '') {
        return null;
    }

    return last.trim();
}

/** Mapa `suboptionKey` → vista (design D3). */
export function pageFromSuboptionKey(suboptionKey: string | null | undefined): PageHelpVista | null {
    if (suboptionKey === null || suboptionKey === undefined) {
        return null;
    }

    const key = suboptionKey.trim();
    if (key === '') {
        return null;
    }

    if (key === 'dashboard') {
        return 'index';
    }

    if (key.includes('editar')) {
        return 'edit';
    }

    if (key.includes('nuevo') || key.includes('nueva') || key.includes('crear')) {
        return 'create';
    }

    return null;
}

/**
 * Code HelpTip de página, o `null` si no hay override ni pareja
 * functionality+vista resoluble.
 */
export function resolvePageHelpCode(breadcrumb: PageHelpBreadcrumbInput): string | null {
    const override = breadcrumb.helpCode?.trim();
    if (override) {
        return override;
    }

    const functionality = functionalityFromOptionHref(breadcrumb.optionHref);
    if (!functionality) {
        return null;
    }

    const page = pageFromSuboptionKey(breadcrumb.suboptionKey);
    if (!page) {
        return null;
    }

    return `${functionality}.${page}`;
}
