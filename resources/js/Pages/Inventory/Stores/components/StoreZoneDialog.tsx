import { type FormEvent, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Checkbox, Field, FormHelpScope, Input } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { postJson, putJson } from '@/lib/http';
import type { StoreMapSegment, StoreZoneRow } from '@/types/inventory';

const CANONICAL_SEGMENTS: StoreMapSegment[] = ['aisle', 'rack', 'level', 'slot'];

const SEGMENT_LABEL: Record<StoreMapSegment, string> = {
    aisle: 'pasillo',
    rack: 'estanteria',
    level: 'nivel',
    slot: 'hueco',
};

const PREVIEW_PARTS: Record<StoreMapSegment, string> = {
    aisle: 'A',
    rack: '01',
    level: '01',
    slot: 'A',
};

type Props = {
    baseUrl: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    zone: StoreZoneRow | null;
    onSaved: () => void;
};

function previewCode(code: string, segments: StoreMapSegment[]): string {
    const head = code.trim() === '' ? 'CODE' : code.trim().toUpperCase();
    const parts = [head, ...segments.map((segment) => PREVIEW_PARTS[segment])];

    return parts.join('-');
}

export default function StoreZoneDialog({
    baseUrl,
    open,
    onOpenChange,
    zone,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const isEdit = zone !== null;
    const templateLocked = Boolean(zone?.has_bins);

    const [code, setCode] = useState(zone?.code ?? '');
    const [name, setName] = useState(zone?.name ?? '');
    const [segments, setSegments] = useState<StoreMapSegment[]>(
        zone?.segments?.length ? zone.segments : [...CANONICAL_SEGMENTS],
    );
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const preview = useMemo(() => previewCode(code, segments), [code, segments]);

    const toggleSegment = (segment: StoreMapSegment, checked: boolean) => {
        setSegments((current) => {
            const next = checked
                ? [...current, segment]
                : current.filter((item) => item !== segment);

            return CANONICAL_SEGMENTS.filter((item) => next.includes(item));
        });
    };

    const onSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setProcessing(true);
        setErrors({});

        try {
            const payload = {
                code,
                name,
                segments,
            };

            if (isEdit && zone) {
                await putJson(`${baseUrl}/${zone.id}`, payload);
            } else {
                await postJson(baseUrl, payload);
            }

            onOpenChange(false);
            onSaved();
        } catch (error) {
            const message = error instanceof Error ? error.message : String(error);
            setErrors({ form: message });
        } finally {
            setProcessing(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t(isEdit ? 'editar_zona' : 'anadir_zona')}</DialogTitle>
                </DialogHeader>
                <FormHelpScope value="store_zones">
                    <form onSubmit={onSubmit} className="space-y-4" data-mode={isEdit ? 'edit' : 'create'}>
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('codigo')}
                                htmlFor="store-zone-code"
                                fieldKey="code"
                                error={errors.code}
                                required
                            >
                                <Input
                                    id="store-zone-code"
                                    value={code}
                                    maxLength={16}
                                    disabled={processing}
                                    onChange={(e) => setCode(e.target.value.toUpperCase())}
                                />
                            </Field>
                            <Field
                                label={t('nombre')}
                                htmlFor="store-zone-name"
                                fieldKey="name"
                                error={errors.name}
                                required
                            >
                                <Input
                                    id="store-zone-name"
                                    value={name}
                                    maxLength={255}
                                    disabled={processing}
                                    onChange={(e) => setName(e.target.value)}
                                />
                            </Field>
                        </div>

                        <div className="space-y-2">
                            <p className="text-sm font-medium text-slate-700">{t('plantilla')}</p>
                            <div className="flex flex-row flex-wrap items-start gap-x-8 gap-y-3">
                                {CANONICAL_SEGMENTS.map((segment) => (
                                    <Field
                                        key={segment}
                                        label={t(SEGMENT_LABEL[segment])}
                                        htmlFor={`store-zone-segment-${segment}`}
                                        fieldKey={segment}
                                        error={segment === 'aisle' ? errors.segments : undefined}
                                        tipAlign="center"
                                        className="w-auto"
                                    >
                                        <Checkbox
                                            id={`store-zone-segment-${segment}`}
                                            checked={segments.includes(segment)}
                                            disabled={processing || templateLocked}
                                            onCheckedChange={(checked) =>
                                                toggleSegment(segment, checked)
                                            }
                                        />
                                    </Field>
                                ))}
                            </div>
                            {templateLocked ? (
                                <p className="text-sm text-slate-600">{t('zona_plantilla_bloqueada')}</p>
                            ) : null}
                        </div>

                        <Field
                            label={t('vista_previa')}
                            htmlFor="store-zone-preview"
                            fieldKey="preview"
                        >
                            <p
                                id="store-zone-preview"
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
                            <Button type="submit" disabled={processing || segments.length === 0}>
                                {t('guardar')}
                            </Button>
                        </DialogFooter>
                    </form>
                </FormHelpScope>
            </DialogContent>
        </Dialog>
    );
}
