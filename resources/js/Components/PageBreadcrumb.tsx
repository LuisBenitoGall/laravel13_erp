import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import HelpTip from '@/Components/HelpTip';
import { resolvePageHelpCode } from '@/lib/resolvePageHelpCode';

export type PageBreadcrumbData = {
    optionKey: string;
    suboptionKey: string;
    optionHref: string;
    /** Params opcionales para interpolación i18n del suboption (p. ej. nombre). */
    suboptionParams?: Record<string, string | number>;
    /**
     * Override del code HelpTip de cabecera (`{functionality}.{index|create|edit}`).
     * Si se omite, se deriva de `optionHref` + `suboptionKey`.
     */
    helpCode?: string;
};

export default function PageBreadcrumb({
    optionKey,
    suboptionKey,
    optionHref,
    suboptionParams,
    helpCode,
}: PageBreadcrumbData) {
    const { t } = useTranslation();
    const resolvedHelpCode = resolvePageHelpCode({ optionHref, suboptionKey, helpCode });

    return (
        <div className="mb-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <Link
                href={optionHref}
                className="text-xl font-semibold tracking-tight text-slate-900 hover:text-brand-ink"
            >
                {t(optionKey)}
            </Link>
            <span className="inline-flex items-center gap-2 text-sm font-normal text-slate-500">
                <span>{t(suboptionKey, suboptionParams)}</span>
                {resolvedHelpCode ? <HelpTip code={resolvedHelpCode} /> : null}
            </span>
        </div>
    );
}
