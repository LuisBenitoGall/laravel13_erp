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
import { cn } from '@/lib/utils';
import type {
    ProductPremiumMasterRow,
    ProductPriceCurrency,
    ProductPriceItem,
} from '@/types/catalog';

type Props = {
    submitUrl: string;
    premiumSubmitUrl: string;
    currentPrice: ProductPriceItem | null;
    priceHistory: ProductPriceItem[];
    premiumTariffs?: ProductPremiumMasterRow[];
    premiumProfitMargins?: ProductPremiumMasterRow[];
    defaultCurrency?: ProductPriceCurrency | null;
    canUpdate?: boolean;
    canManagePremium?: boolean;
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
    premiumSubmitUrl,
    currentPrice,
    priceHistory,
    premiumTariffs = [],
    premiumProfitMargins = [],
    defaultCurrency = null,
    canUpdate = true,
    canManagePremium = true,
}: Props) {
    const { t, i18n } = useTranslation();

    const form = useForm<{
        reference_cost: string;
        base_sale_price: string;
    }>({
        reference_cost: currentPrice?.reference_cost ?? '',
        base_sale_price: currentPrice?.base_sale_price ?? '',
    });

    const premiumForm = useForm<{
        tariffs: { tariff_id: number; discount_rate: string }[];
        profit_margins: { profit_margin_id: number; margin_rate: string }[];
    }>({
        tariffs: premiumTariffs.map((row) => ({
            tariff_id: row.id,
            discount_rate: row.rate,
        })),
        profit_margins: premiumProfitMargins.map((row) => ({
            profit_margin_id: row.id,
            margin_rate: row.rate,
        })),
    });

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl, { preserveScroll: true });
    };

    const onPremiumSubmit = (e: FormEvent) => {
        e.preventDefault();
        premiumForm.put(premiumSubmitUrl, { preserveScroll: true });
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

            {currentPrice ? (
                <form
                    onSubmit={onPremiumSubmit}
                    className="mt-6 space-y-4 border-t border-slate-200 pt-6"
                    data-testid="product-premium-rates-panel"
                >
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">
                            {t('productos_premium')}
                        </h2>
                        <p className="mt-1 text-sm text-slate-600">{t('productos_premium_ayuda')}</p>
                    </div>

                    <section className="space-y-3" data-testid="product-premium-tariffs">
                        <h3 className="text-sm font-medium text-slate-800">
                            {t('productos_premium_tarifas')}
                        </h3>
                        {premiumTariffs.length === 0 ? (
                            <p className="text-sm text-slate-500">{t('productos_premium_vacio')}</p>
                        ) : (
                            <ul className="divide-y divide-slate-200 rounded-md border border-slate-200">
                                {premiumTariffs.map((row, index) => (
                                    <li
                                        key={row.id}
                                        className="grid grid-cols-1 items-end gap-3 px-3 py-3 md:grid-cols-[1fr_8rem]"
                                    >
                                        <p className="text-sm text-slate-800">{row.name}</p>
                                        <Field
                                            label={t('descuento')}
                                            htmlFor={`product-premium-tariff-${row.id}`}
                                            fieldKey="discount_rate"
                                        >
                                            <NumberInput
                                                id={`product-premium-tariff-${row.id}`}
                                                decimals={4}
                                                disabled={!canManagePremium}
                                                className={cn(row.is_premium && 'bg-amber-100')}
                                                value={
                                                    premiumForm.data.tariffs[index]?.discount_rate ??
                                                    row.rate
                                                }
                                                onChange={(value) => {
                                                    const next = [...premiumForm.data.tariffs];
                                                    next[index] = {
                                                        tariff_id: row.id,
                                                        discount_rate: value,
                                                    };
                                                    premiumForm.setData('tariffs', next);
                                                }}
                                            />
                                        </Field>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="space-y-3" data-testid="product-premium-margins">
                        <h3 className="text-sm font-medium text-slate-800">
                            {t('productos_premium_margenes')}
                        </h3>
                        {premiumProfitMargins.length === 0 ? (
                            <p className="text-sm text-slate-500">{t('productos_premium_vacio')}</p>
                        ) : (
                            <ul className="divide-y divide-slate-200 rounded-md border border-slate-200">
                                {premiumProfitMargins.map((row, index) => (
                                    <li
                                        key={row.id}
                                        className="grid grid-cols-1 items-end gap-3 px-3 py-3 md:grid-cols-[1fr_8rem]"
                                    >
                                        <p className="text-sm text-slate-800">{row.name}</p>
                                        <Field
                                            label={t('margen_beneficio')}
                                            htmlFor={`product-premium-margin-${row.id}`}
                                            fieldKey="margin_rate"
                                        >
                                            <NumberInput
                                                id={`product-premium-margin-${row.id}`}
                                                decimals={4}
                                                disabled={!canManagePremium}
                                                className={cn(row.is_premium && 'bg-amber-100')}
                                                value={
                                                    premiumForm.data.profit_margins[index]
                                                        ?.margin_rate ?? row.rate
                                                }
                                                onChange={(value) => {
                                                    const next = [...premiumForm.data.profit_margins];
                                                    next[index] = {
                                                        profit_margin_id: row.id,
                                                        margin_rate: value,
                                                    };
                                                    premiumForm.setData('profit_margins', next);
                                                }}
                                            />
                                        </Field>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    {canManagePremium ? (
                        <FormActions>
                            <Button type="submit" disabled={premiumForm.processing}>
                                {t('guardar_productos_premium')}
                            </Button>
                        </FormActions>
                    ) : null}
                </form>
            ) : null}
        </FormHelpScope>
    );
}
