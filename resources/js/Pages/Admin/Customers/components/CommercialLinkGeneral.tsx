import { useTranslation } from 'react-i18next';

import type { SelectOption } from '@/Components/Form';
import type { CommercialLinkCodes } from '@/types/admin';

import CommercialLinkCodesForm from './CommercialLinkCodesForm';

type Side = 'customer' | 'provider';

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
}: Props) {
    const { t } = useTranslation();

    const rows: Array<{ labelKey: string; value: string }> = [
        { labelKey: 'razon_social', value: name ?? '—' },
        { labelKey: 'nombre_comercial', value: tradename ?? '—' },
        { labelKey: 'nif', value: nif ?? '—' },
        { labelKey: 'empresa_tutelada', value: isTutored ? t('si') : t('no') },
        { labelKey: 'b2b', value: b2b ? t('si') : t('no') },
        { labelKey: 'b2c', value: b2c ? t('si') : t('no') },
    ];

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
