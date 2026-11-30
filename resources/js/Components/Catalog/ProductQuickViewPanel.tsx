import { Link } from '@inertiajs/react';
import { ImageIcon, X } from 'lucide-react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/Components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/Components/ui/sheet';
import { capitalizeLabel } from '@/lib/capitalizeLabel';

export type ProductQuickViewPayload = {
    product: {
        id: number;
        name: string;
        status: string;
        type: string;
    };
    family: string | null;
    categories: string[];
    tags: string[];
    featured_url: string | null;
    can_edit: boolean;
};

export type ProductQuickViewPanelProps = {
    open: boolean;
    onClose: () => void;
    loading: boolean;
    payload: ProductQuickViewPayload | null;
    /** Si null/undefined, no se muestra Editar. */
    editHref?: string | null;
};

function preventDismiss(event: Event): void {
    event.preventDefault();
}

function ChipList({ items, emptyLabel }: { items: string[]; emptyLabel: string }) {
    if (items.length === 0) {
        return <p className="text-sm text-slate-500">{emptyLabel}</p>;
    }

    return (
        <ul className="flex flex-wrap gap-1.5">
            {items.map((item) => (
                <li
                    key={item}
                    className="rounded-md bg-slate-100 px-2 py-0.5 text-sm text-slate-700"
                >
                    {capitalizeLabel(item)}
                </li>
            ))}
        </ul>
    );
}

export default function ProductQuickViewPanel({
    open,
    onClose,
    loading,
    payload,
    editHref = null,
}: ProductQuickViewPanelProps) {
    const { t } = useTranslation();

    return (
        <Sheet open={open} modal={false}>
            <SheetContent
                side="right"
                className="w-full max-w-md overflow-y-auto"
                data-testid="product-quick-view-panel"
                onInteractOutside={preventDismiss}
                onPointerDownOutside={preventDismiss}
                onEscapeKeyDown={preventDismiss}
            >
                <SheetHeader className="flex-row items-start justify-between gap-3 space-y-0 pr-0">
                    <div className="min-w-0 flex-1 space-y-1">
                        <SheetTitle>{t('producto')}</SheetTitle>
                        {payload?.product.name ? (
                            <p className="truncate text-sm font-medium text-slate-700">
                                {payload.product.name}
                            </p>
                        ) : null}
                    </div>
                    <div className="flex shrink-0 items-center gap-1">
                        {editHref ? (
                            <Button asChild size="sm" variant="secondary">
                                <Link href={editHref}>{t('editar')}</Link>
                            </Button>
                        ) : null}
                        <Button
                            type="button"
                            size="icon-sm"
                            variant="ghost"
                            aria-label={t('cerrar')}
                            data-testid="product-quick-view-close"
                            onClick={onClose}
                        >
                            <X className="h-4 w-4" />
                        </Button>
                    </div>
                </SheetHeader>

                <div className="mt-4 space-y-5">
                    {loading && !payload ? (
                        <div
                            className="animate-pulse space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-5"
                            data-testid="product-quick-view-loading"
                        >
                            <div className="mx-auto h-32 w-full max-w-xs rounded-lg bg-slate-200" />
                            <div className="mx-auto h-4 w-40 rounded bg-slate-200" />
                            <div className="h-3 w-full rounded bg-slate-200" />
                            <div className="h-3 w-5/6 rounded bg-slate-200" />
                        </div>
                    ) : payload ? (
                        <>
                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                {payload.featured_url ? (
                                    <img
                                        src={payload.featured_url}
                                        alt={payload.product.name}
                                        className="mx-auto max-h-56 w-full object-contain"
                                        data-testid="product-quick-view-featured"
                                    />
                                ) : (
                                    <div
                                        className="flex h-40 flex-col items-center justify-center gap-2 text-slate-400"
                                        data-testid="product-quick-view-placeholder"
                                    >
                                        <ImageIcon className="h-10 w-10" aria-hidden />
                                        <span className="text-sm">{t('sin_imagen')}</span>
                                    </div>
                                )}
                            </div>

                            <section className="space-y-1">
                                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    {t('familia')}
                                </h3>
                                <p className="text-sm text-slate-800">
                                    {payload.family
                                        ? capitalizeLabel(payload.family)
                                        : t('sin_familia')}
                                </p>
                            </section>

                            <section className="space-y-1.5">
                                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    {t('categorias')}
                                </h3>
                                <ChipList
                                    items={payload.categories}
                                    emptyLabel={t('sin_categorias')}
                                />
                            </section>

                            <section className="space-y-1.5">
                                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    {t('etiquetas')}
                                </h3>
                                <ChipList items={payload.tags} emptyLabel={t('sin_etiquetas')} />
                            </section>
                        </>
                    ) : null}
                </div>
            </SheetContent>
        </Sheet>
    );
}
