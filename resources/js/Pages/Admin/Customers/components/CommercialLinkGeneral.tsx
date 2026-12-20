import { router } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import type { SelectOption } from '@/Components/Form';
import { Field, FormHelpScope, RadioGroup } from '@/Components/Form';
import type { CommercialLinkCodes } from '@/types/admin';

import CommercialLinkCodesForm from './CommercialLinkCodesForm';

type Side = 'customer' | 'provider';
type PricingMode = 'none' | 'discount' | 'margin';

type Props = {
    name: string | null;
    tradename: string | null;
    nif: string | null;
    isTutored: boolean;
    b2b: boolean;
    b2c: boolean;
    codesSubmitUrl: string;
    ownSide: Side;
    codes: CommercialLinkCodes;
    patternOptions: SelectOption[];
    /** Solo rama cliente: radio Ninguno/Tarifa/Margen. */
    pricingMode?: PricingMode;
    pricingModeSubmitUrl?: string;
    canManagePricingMode?: boolean;
};

/** Tab General: códigos del circuito (inicio del card) + identidad RO de la contraparte. */
export default function CommercialLinkGeneral({
    name,
    tradename,
    nif,
    isTutored,
    b2b,
    b2c,
    codesSubmitUrl,
    ownSide,
    codes,
    patternOptions,
    pricingMode = 'none',
    pricingModeSubmitUrl,
    canManagePricingMode = false,
}: Props) {
    const { t } = useTranslation();
    const showPricingMode = ownSide === 'customer' && pricingModeSubmitUrl !== undefined;
    const [mode, setMode] = useState<PricingMode>(pricingMode);

    useEffect(() => {
        setMode(pricingMode);
    }, [pricingMode]);

    const rows: Array<{ labelKey: string; value: string }> = [
        { labelKey: 'razon_social', value: name ?? '—' },
        { labelKey: 'nombre_comercial', value: tradename ?? '—' },
        { labelKey: 'nif', value: nif ?? '—' },
        { labelKey: 'empresa_tutelada', value: isTutored ? t('si') : t('no') },
        { labelKey: 'b2b', value: b2b ? t('si') : t('no') },
        { labelKey: 'b2c', value: b2c ? t('si') : t('no') },
    ];

    const onPricingModeChange = (value: string) => {
        if (!showPricingMode || !canManagePricingMode || pricingModeSubmitUrl === undefined) {
            return;
        }

        const next = value as PricingMode;
        if (next === mode) {
            return;
        }

        setMode(next);

        router.put(
            pricingModeSubmitUrl,
            { pricing_mode: next },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setMode(pricingMode);
                    const message = Object.values(errors)[0];
                    if (message) {
                        toast.error(String(message));
                    }
                },
            },
        );
    };

    return (
        <div
            className="space-y-6 rounded-xl border border-slate-200 bg-white p-6"
            data-testid="commercial-link-general"
        >
            <CommercialLinkCodesForm
                submitUrl={codesSubmitUrl}
                ownSide={ownSide}
                codes={codes}
                patternOptions={patternOptions}
            />

            {showPricingMode ? (
                <FormHelpScope value="customers">
                    <div className="grid grid-cols-1 gap-4 border-t border-slate-200 pt-6 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,1.1fr)] lg:items-start lg:gap-6">
                        <Field
                            label={t('cliente_modalidad_precio')}
                            htmlFor="customer-pricing-mode"
                            fieldKey="pricing_mode"
                            tipAlign="center"
                        >
                            <RadioGroup
                                id="customer-pricing-mode"
                                name="pricing_mode"
                                value={mode}
                                disabled={!canManagePricingMode}
                                options={[
                                    { value: 'none', label: t('cliente_modalidad_none') },
                                    { value: 'discount', label: t('cliente_modalidad_discount') },
                                    { value: 'margin', label: t('cliente_modalidad_margin') },
                                ]}
                                onChange={onPricingModeChange}
                            />
                        </Field>

                        <aside
                            role="note"
                            aria-label={t('importante')}
                            className="rounded-lg border-2 border-brand bg-brand-muted px-4 py-3 shadow-sm"
                        >
                            <div className="flex gap-3">
                                <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand text-brand-foreground">
                                    <Info className="h-4 w-4" aria-hidden />
                                </span>
                                <div className="min-w-0 space-y-1">
                                    <p className="text-sm font-semibold text-brand-ink">
                                        {t('importante')}
                                    </p>
                                    <p className="text-sm leading-relaxed text-brand-ink/90">
                                        {t('cliente_modalidad_precio_ayuda')}
                                    </p>
                                </div>
                            </div>
                        </aside>
                    </div>
                </FormHelpScope>
            ) : null}

            <dl className="grid grid-cols-1 gap-4 border-t border-slate-200 pt-6 md:grid-cols-2">
                {rows.map((row) => (
                    <div key={row.labelKey}>
                        <dt className="text-xs text-slate-500">{t(row.labelKey)}</dt>
                        <dd className="text-sm font-medium text-slate-900">{row.value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
