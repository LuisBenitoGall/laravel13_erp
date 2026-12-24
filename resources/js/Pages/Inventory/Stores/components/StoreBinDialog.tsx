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

type Props = {
    baseUrl: string;
    zone: StoreZoneRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: () => void;
};

function emptySegments(zone: StoreZoneRow): Record<StoreMapSegment, string> {
    return {
        aisle: '',
        rack: '',
        level: '',
        slot: '',
        ...Object.fromEntries(zone.segments.map((segment) => [segment, ''])),
    };
}

const BIN_SEGMENTS: StoreMapSegment[] = ['aisle', 'rack', 'level', 'slot'];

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

        if (key.startsWith('segments.')) {
            const segment = key.slice('segments.'.length);

            if (BIN_SEGMENTS.includes(segment as StoreMapSegment)) {
                next[segment] = message;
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

function previewCode(zoneCode: string, segments: StoreMapSegment[], values: Record<string, string>): string {
    const parts = [
        zoneCode,
        ...segments.map((segment) => {
            const value = values[segment]?.trim().toUpperCase() ?? '';

            return value === '' ? '…' : value;
        }),
    ];

    return parts.join('-');
}

export default function StoreBinDialog({ baseUrl, zone, open, onOpenChange, onSaved }: Props) {
    const { t } = useTranslation();
    const [values, setValues] = useState<Record<StoreMapSegment, string>>(() => emptySegments(zone));
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const preview = useMemo(
        () => previewCode(zone.code, zone.segments, values),
        [zone.code, zone.segments, values],
    );

    const incomplete = zone.segments.some((segment) => values[segment].trim() === '');

    const onSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setProcessing(true);
        setErrors({});

        try {
            const segments: Record<string, string> = {};

            for (const segment of zone.segments) {
                segments[segment] = values[segment];
            }

            await postJson(baseUrl, { segments });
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
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('anadir_hueco')}</DialogTitle>
                </DialogHeader>
                <FormHelpScope value="store_bins">
                    <form onSubmit={onSubmit} className="space-y-4" data-mode="create">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('zonas')}
                                htmlFor="store-bin-zone-code"
                                fieldKey="zone_code"
                            >
                                <Input
                                    id="store-bin-zone-code"
                                    value={zone.code}
                                    maxLength={16}
                                    disabled
                                    readOnly
                                />
                            </Field>
                            {zone.segments.map((segment) => (
                                <Field
                                    key={segment}
                                    label={t(SEGMENT_LABEL[segment])}
                                    htmlFor={`store-bin-segment-${segment}`}
                                    fieldKey={segment}
                                    error={errors[segment]}
                                    required
                                >
                                    <Input
                                        id={`store-bin-segment-${segment}`}
                                        value={values[segment]}
                                        maxLength={16}
                                        disabled={processing}
                                        onChange={(event) =>
                                            setValues((current) => ({
                                                ...current,
                                                [segment]: event.target.value.toUpperCase(),
                                            }))
                                        }
                                    />
                                </Field>
                            ))}
                        </div>

                        <Field
                            label={t('vista_previa')}
                            htmlFor="store-bin-preview"
                            fieldKey="preview"
                        >
                            <p
                                id="store-bin-preview"
                                className="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-800"
                            >
                                {preview}
                            </p>
                        </Field>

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
                            <Button type="submit" disabled={processing || incomplete}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
