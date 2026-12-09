import { router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import { Field, FormActions, FormHelpScope, Input, Select, type SelectOption } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { cn } from '@/lib/utils';
import type { CommercialLinkCodeSideData, CommercialLinkCodes } from '@/types/admin';

type Side = 'customer' | 'provider';

type Props = {
    submitUrl: string;
    /** Mitad que emite la sesión: Mis clientes → `customer`, Mis proveedores → `provider`. */
    ownSide: Side;
    codes: CommercialLinkCodes;
    /** Patrones Active del doc_type propio (vacío si ya hay emisión o legacy). */
    patternOptions: SelectOption[];
};

const SIDE_LABEL_KEYS: Record<Side, string> = {
    customer: 'codigo_cliente',
    provider: 'codigo_proveedor',
};

const READ_ONLY_CLASS =
    'cursor-default border-slate-200 bg-slate-50 font-mono text-slate-700 shadow-none focus-visible:border-slate-300 focus-visible:ring-0';

/**
 * Códigos del lado propio en el tab General. XOR patrón ↔ legacy:
 * - sin nada → selector de patrón + input legacy (si rellenas uno, se oculta el otro);
 * - emitido → código RO + trash (reset vía clear_own_code, con confirm);
 * - solo legacy → input legacy (sin dropdown hasta vaciarlo).
 * Nunca muestra la mitad ajena del circuito.
 */
export default function CommercialLinkCodesForm({ submitUrl, ownSide, codes, patternOptions }: Props) {
    const { t } = useTranslation();
    const own: CommercialLinkCodeSideData = codes[ownSide];
    const [confirmClearOpen, setConfirmClearOpen] = useState(false);

    const form = useForm({
        own_pattern_id: '',
        own_legacy: own.legacy_code ?? '',
    });

    const errors = form.errors as Record<string, string | undefined>;
    const legacyDraft = form.data.own_legacy.trim();
    const patternChosen = form.data.own_pattern_id !== '';
    // Patrón solo si no hay emisión ni legacy persistido, y el draft de legado está vacío.
    const showPattern = !own.emitted && own.legacy_code === null && legacyDraft === '';
    const showLegacy = !own.emitted && !patternChosen;

    const patternSelectOptions = useMemo<SelectOption[]>(
        () => [{ value: '', label: t('sin_patron') }, ...patternOptions],
        [patternOptions, t],
    );

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            [`${ownSide}_numbering_pattern_id`]: data.own_pattern_id === '' ? null : Number(data.own_pattern_id),
            [`legacy_${ownSide}_code`]: data.own_legacy,
        }));
        form.put(submitUrl, {
            preserveScroll: true,
            onSuccess: () => form.setData('own_pattern_id', ''),
        });
    };

    const clearEmitted = () => {
        router.put(submitUrl, { clear_own_code: true }, { preserveScroll: true });
    };

    return (
        <FormHelpScope value="commercial_link_codes">
            <form
                onSubmit={onSubmit}
                className="space-y-4"
                data-testid="commercial-link-codes"
            >
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {own.emitted ? (
                        <Field
                            label={t(SIDE_LABEL_KEYS[ownSide])}
                            htmlFor={`link-${ownSide}-code`}
                            fieldKey={`${ownSide}_code`}
                            help={t('codigo_emitido_reset_ayuda')}
                        >
                            {/* Input h-10 + botón misma altura (size icon = h-9 por defecto). */}
                            <div className="flex w-full items-stretch">
                                <Input
                                    id={`link-${ownSide}-code`}
                                    value={own.code ?? ''}
                                    readOnly
                                    tabIndex={-1}
                                    className={cn(READ_ONLY_CLASS, 'min-w-0 flex-1 rounded-r-none border-r-0')}
                                    data-testid={`link-${ownSide}-emitted-code`}
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    className="h-10 w-10 shrink-0 rounded-l-none border-slate-200"
                                    onClick={() => setConfirmClearOpen(true)}
                                    disabled={form.processing}
                                    aria-label={t('eliminar_codigo')}
                                    data-testid={`link-${ownSide}-clear-code`}
                                >
                                    <Trash2 className="h-4 w-4" aria-hidden />
                                </Button>
                            </div>
                        </Field>
                    ) : showPattern ? (
                        <Field
                            label={t('patron_codigo')}
                            htmlFor={`link-${ownSide}-pattern`}
                            fieldKey={`${ownSide}_numbering_pattern_id`}
                            error={errors[`${ownSide}_numbering_pattern_id`]}
                            help={t('patron_codigo_ayuda')}
                        >
                            <Select
                                id={`link-${ownSide}-pattern`}
                                options={patternSelectOptions}
                                value={form.data.own_pattern_id}
                                onChange={(value) => form.setData('own_pattern_id', value)}
                            />
                        </Field>
                    ) : null}

                    {showLegacy ? (
                        <Field
                            label={t('codigo_legado')}
                            htmlFor={`link-${ownSide}-legacy`}
                            fieldKey={`legacy_${ownSide}_code`}
                            error={errors[`legacy_${ownSide}_code`]}
                            help={t('codigo_legado_xor_ayuda')}
                        >
                            <Input
                                id={`link-${ownSide}-legacy`}
                                value={form.data.own_legacy}
                                onChange={(e) => form.setData('own_legacy', e.target.value)}
                                data-testid={`link-${ownSide}-legacy`}
                            />
                        </Field>
                    ) : null}
                </div>

                {!own.emitted ? (
                    <FormActions>
                        <Button type="submit" disabled={form.processing}>
                            {t('guardar')}
                        </Button>
                    </FormActions>
                ) : null}
            </form>

            <ConfirmDialog
                open={confirmClearOpen}
                onOpenChange={setConfirmClearOpen}
                title={t('eliminar_codigo_confirmacion')}
                description={own.code ?? undefined}
                confirmLabel={t('eliminar')}
                onConfirm={clearEmitted}
            />
        </FormHelpScope>
    );
}
