import { type FormEvent, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormHelpScope, Input } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { isHttpJsonError, postJson } from '@/lib/http';
import type { StoreMapSegment, StoreZoneRow } from '@/types/inventory';

const SEGMENT_LABEL: Record<StoreMapSegment, string> = {
    aisle: 'pasillo',
    rack: 'estanteria',
    level: 'nivel',
    slot: 'hueco',
};

type RangeValue = {
    from: string;
    to: string;
};

type PreviewResult = {
    count: number;
    samples: string[];
    collisions: string[];
};

type Props = {
    baseUrl: string;
    zone: StoreZoneRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: () => void;
};

function emptyRanges(zone: StoreZoneRow): Record<StoreMapSegment, RangeValue> {
    return {
        aisle: { from: '', to: '' },
        rack: { from: '', to: '' },
        level: { from: '', to: '' },
        slot: { from: '', to: '' },
        ...Object.fromEntries(zone.segments.map((segment) => [segment, { from: '', to: '' }])),
    };
}

function errorsFromSubmit(error: unknown): Record<string, string> {
    if (!isHttpJsonError(error)) {
        return { form: error instanceof Error ? error.message : String(error) };
    }

    const next: Record<string, string> = {};
    const globalMessages: string[] = [];

    for (const [key, messages] of Object.entries(error.errors)) {
        const message = messages[0];

        if (!message) {
            continue;
        }

        if (key.startsWith('ranges.')) {
            const rest = key.slice('ranges.'.length);
            const [segment, bound] = rest.split('.');

            if (segment) {
                next[bound ? `${segment}_${bound}` : segment] = message;
                continue;
            }
        }

        globalMessages.push(message);
    }

    if (globalMessages.length > 0) {
        next.form = globalMessages[0];
    } else if (Object.keys(next).length === 0) {
        next.form = error.message;
    }

    return next;
}

export default function StoreBinGenerateDialog({
    baseUrl,
    zone,
    open,
    onOpenChange,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const [ranges, setRanges] = useState<Record<StoreMapSegment, RangeValue>>(() => emptyRanges(zone));
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [preview, setPreview] = useState<PreviewResult | null>(null);

    const incomplete = zone.segments.some(
        (segment) => ranges[segment].from.trim() === '' || ranges[segment].to.trim() === '',
    );

    const payload = useMemo(() => {
        const next: Record<string, RangeValue> = {};

        for (const segment of zone.segments) {
            next[segment] = ranges[segment];
        }

        return { ranges: next };
    }, [ranges, zone.segments]);

    const canConfirm = preview !== null && preview.collisions.length === 0 && !processing;

    const updateRange = (segment: StoreMapSegment, bound: 'from' | 'to', value: string) => {
        setPreview(null);
        setRanges((current) => ({
            ...current,
            [segment]: {
                ...current[segment],
                [bound]: value.toUpperCase(),
            },
        }));
    };

    const onPreview = async () => {
        setProcessing(true);
        setErrors({});

        try {
            const result = await postJson<PreviewResult>(`${baseUrl}/generate/preview`, payload);
            setPreview(result);
        } catch (error) {
            setPreview(null);
            setErrors(errorsFromSubmit(error));
        } finally {
            setProcessing(false);
        }
    };

    const onSubmit = async (event: FormEvent) => {
        event.preventDefault();

        if (!canConfirm) {
            return;
        }

        setProcessing(true);
        setErrors({});

        try {
            await postJson(`${baseUrl}/generate`, payload);
            onOpenChange(false);
            onSaved();
        } catch (error) {
            setErrors(errorsFromSubmit(error));
        } finally {
            setProcessing(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('generar_huecos')}</DialogTitle>
                </DialogHeader>
                <FormHelpScope value="store_bins">
                    <form onSubmit={onSubmit} className="space-y-4" data-mode="generate">
                        <Field
                            label={t('zonas')}
                            htmlFor="store-bin-generate-zone-code"
                            fieldKey="zone_code"
                        >
                            <Input
                                id="store-bin-generate-zone-code"
                                value={zone.code}
                                maxLength={16}
                                disabled
                                readOnly
                            />
                        </Field>

                        {zone.segments.map((segment) => (
                            <div key={segment} className="space-y-2">
                                <p className="text-sm font-medium">{t(SEGMENT_LABEL[segment])}</p>
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <Field
                                        label={t('desde')}
                                        htmlFor={`store-bin-generate-${segment}-from`}
                                        fieldKey={`${segment}_from`}
                                        error={errors[`${segment}_from`] ?? errors[segment]}
                                        required
                                    >
                                        <Input
                                            id={`store-bin-generate-${segment}-from`}
                                            value={ranges[segment].from}
                                            maxLength={16}
                                            disabled={processing}
                                            onChange={(event) =>
                                                updateRange(segment, 'from', event.target.value)
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label={t('hasta')}
                                        htmlFor={`store-bin-generate-${segment}-to`}
                                        fieldKey={`${segment}_to`}
                                        error={errors[`${segment}_to`]}
                                        required
                                    >
                                        <Input
                                            id={`store-bin-generate-${segment}-to`}
                                            value={ranges[segment].to}
                                            maxLength={16}
                                            disabled={processing}
                                            onChange={(event) =>
                                                updateRange(segment, 'to', event.target.value)
                                            }
                                        />
                                    </Field>
                                </div>
                            </div>
                        ))}

                        {preview ? (
                            <div className="space-y-2">
                                <p className="text-sm">
                                    {t('huecos_a_crear')}: {preview.count}
                                </p>
                                <Field
                                    label={t('muestra_codigos')}
                                    htmlFor="store-bin-generate-samples"
                                    fieldKey="samples"
                                >
                                    <ul
                                        id="store-bin-generate-samples"
                                        className="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-800"
                                    >
                                        {preview.samples.map((code) => (
                                            <li key={code}>{code}</li>
                                        ))}
                                    </ul>
                                </Field>
                                {preview.collisions.length > 0 ? (
                                    <p className="text-sm text-red-600" role="alert">
                                        {t('hueco_tanda_choque')}
                                    </p>
                                ) : null}
                            </div>
                        ) : null}

                        {errors.form ? (
                            <p className="text-sm text-red-600" role="alert">
                                {errors.form}
                            </p>
                        ) : null}

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => onOpenChange(false)}
                            >
                                {t('cancelar')}
                            </Button>
                            <Button
                                type="button"
                                variant="secondary"
                                disabled={processing || incomplete}
                                onClick={onPreview}
                            >
                                {t('previsualizar')}
                            </Button>
                            <Button type="submit" disabled={!canConfirm}>
                                {t('confirmar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
