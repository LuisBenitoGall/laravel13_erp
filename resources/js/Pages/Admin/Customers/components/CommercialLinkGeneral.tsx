import { router } from '@inertiajs/react';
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
                    <div className="border-t border-slate-200 pt-6">
                        <Field
                            label={t('cliente_modalidad_precio')}
                            htmlFor="customer-pricing-mode"
                            fieldKey="pricing_mode"
                            tipAlign="center"
                            help={t('cliente_modalidad_precio_ayuda')}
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
