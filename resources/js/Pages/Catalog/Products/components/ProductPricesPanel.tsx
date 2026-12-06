import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    InputGroup,
    NumberInput,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { formatDateTime, formatDecimal } from '@/lib/format';
import type { ProductPriceCurrency, ProductPriceItem } from '@/types/catalog';

type Props = {
    submitUrl: string;
    currentPrice: ProductPriceItem | null;
    priceHistory: ProductPriceItem[];
    defaultCurrency?: ProductPriceCurrency | null;
    canUpdate?: boolean;
};

function currencyAddon(currency: ProductPriceCurrency | null | undefined): string {
    if (!currency) {
        return '';
    }

    const symbol = currency.symbol?.trim() ?? '';
    if (symbol !== '') {
        return symbol;
    }

    return currency.code?.trim() ?? '';
}

export default function ProductPricesPanel({
    submitUrl,
    currentPrice,
    priceHistory,
    defaultCurrency = null,
    canUpdate = true,
}: Props) {
    const { t, i18n } = useTranslation();

    const form = useForm<{
        reference_cost: string;
        base_sale_price: string;
    }>({
        reference_cost: currentPrice?.reference_cost ?? '',
        base_sale_price: currentPrice?.base_sale_price ?? '',
    });

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl, { preserveScroll: true });
    };

    const statusLabel = (status: ProductPriceItem['status']): string =>
        status === 'current' ? t('precio_status_current') : t('precio_status_superseded');

    const addon = currencyAddon(defaultCurrency);
    const showCurrencyHint = defaultCurrency === null;

    return (
        <FormHelpScope value="products">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-testid="product-prices-panel"
            >
                <div>
                    <h2 className="text-sm font-semibold text-slate-900">{t('precios')}</h2>
                    <p className="mt-1 text-sm text-slate-600">{t('precios_producto_ayuda')}</p>
                </div>

                <section className="space-y-4" data-testid="product-prices-current">
                    <h3 className="text-sm font-medium text-slate-800">
                        {t('precios_vigente')}
                    </h3>

                    {!currentPrice ? (
                        <p
                            className="text-sm text-slate-600"
                            data-testid="product-prices-empty-state"
                        >
                            {t('precios_empty_state')}
                        </p>
                    ) : null}

                    <div className="max-w-xl space-y-4">
                        <Field
                            label={t('precio_coste_referencia')}
                            htmlFor="product-reference-cost"
                            fieldKey="reference_cost"
                            error={form.errors.reference_cost}
                            required
                        >
                            <InputGroup addon={addon}>
                                <NumberInput
                                    id="product-reference-cost"
                                    decimals={4}
                                    value={form.data.reference_cost}
                                    disabled={!canUpdate}
                                    onChange={(value) => form.setData('reference_cost', value)}
                                />
                            </InputGroup>
                        </Field>

                        <Field
                            label={t('precio_venta_base')}
                            htmlFor="product-base-sale-price"
                            fieldKey="base_sale_price"
                            error={form.errors.base_sale_price}
                            required
                        >
                            <InputGroup addon={addon}>
                                <NumberInput
                                    id="product-base-sale-price"
                                    decimals={3}
                                    value={form.data.base_sale_price}
                                    disabled={!canUpdate}
                                    onChange={(value) => form.setData('base_sale_price', value)}
                                />
                            </InputGroup>
                        </Field>

                        {showCurrencyHint ? (
                            <p
                                className="text-sm text-amber-700"
                                data-testid="product-prices-currency-hint"
                            >
                                {t('precios_moneda_default_aviso')}
                            </p>
                        ) : null}
                    </div>

                    {canUpdate ? (
                        <FormActions>
                            <Button type="submit" disabled={form.processing}>
                                {t('guardar')}
                            </Button>
                        </FormActions>
                    ) : null}
                </section>

                <section className="space-y-3" data-testid="product-prices-history">
                    <h3 className="text-sm font-medium text-slate-800">
                        {t('precios_historico')}
                    </h3>

                    {priceHistory.length === 0 ? (
                        <p className="text-sm text-slate-500">{t('precios_historico_vacio')}</p>
                    ) : (
                        <ul className="divide-y divide-slate-200 rounded-md border border-slate-200">
                            {priceHistory.map((row) => {
                                const rowAddon = currencyAddon(row.currency);

                                return (
                                    <li
                                        key={row.id}
                                        className="grid grid-cols-1 gap-2 px-3 py-3 text-sm md:grid-cols-5"
                                        data-testid="product-prices-history-row"
                                    >
                                        <div>
                                            <p className="text-xs text-slate-500">
                                                {t('precio_coste_referencia')}
                                            </p>
                                            <p className="font-mono text-right text-slate-800 md:text-left">
                                                {formatDecimal(
                                                    row.reference_cost,
                                                    4,
                                                    i18n.language,
                                                )}
                                                {rowAddon ? ` ${rowAddon}` : ''}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-slate-500">
                                                {t('precio_venta_base')}
                                            </p>
                                            <p className="font-mono text-right text-slate-800 md:text-left">
                                                {formatDecimal(
                                                    row.base_sale_price,
                                                    3,
                                                    i18n.language,
                                                )}
                                                {rowAddon ? ` ${rowAddon}` : ''}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-slate-500">{t('estado')}</p>
                                            <p className="text-slate-800">
                                                {statusLabel(row.status)}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-slate-500">{t('desde')}</p>
                                            <p className="text-slate-800">
                                                {formatDateTime(row.created_at, i18n.language) ||
                                                    '—'}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-slate-500">{t('hasta')}</p>
                                            <p className="text-slate-800">
                                                {row.status === 'current'
                                                    ? t('precios_precio_actual')
                                                    : formatDateTime(
                                                          row.updated_at,
                                                          i18n.language,
                                                      ) || '—'}
                                            </p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </section>
            </form>
        </FormHelpScope>
    );
}
