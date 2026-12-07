import { router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, X } from 'lucide-react';
import { FormEvent, useMemo, useRef } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FormActions,
    FormHelpScope,
    Input,
    NumberInput,
    Select,
    Switch,
} from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import type {
    NumberingSegment,
    NumberingSegmentType,
    ProductPatternLimits,
    ProductPatternRow,
    ProductPatternStatus,
} from '@/types/catalog';

import { patternPreview } from './patternPreview';

type SegmentDraft = {
    uid: number;
    type: NumberingSegmentType;
    value: string;
    width: string;
};

type Props = {
    mode: 'create' | 'edit';
    submitUrl: string;
    initial?: ProductPatternRow;
    limits?: ProductPatternLimits;
};

const INDEX_URL = '/admin/products/patterns';

const SEGMENT_LABEL_KEYS: Record<NumberingSegmentType, string> = {
    text: 'segmento_texto',
    digits: 'segmento_digitos',
    year: 'anio',
};

export default function ProductPatternForm({ mode, submitUrl, initial, limits }: Props) {
    const { t } = useTranslation();
    const nextUid = useRef(1);

    const form = useForm({
        name: initial?.name ?? '',
        status: (initial?.status ?? 'inactive') as ProductPatternStatus,
        is_default: initial?.is_default ?? false,
        segments: (mode === 'create'
            ? [{ uid: 0, type: 'digits', value: '', width: '5' }]
            : []) as SegmentDraft[],
    });

    const errors = form.errors as Record<string, string | undefined>;
    const maxSegments = limits?.max_segments ?? 8;

    const statusOptions = useMemo(
        () => [
            { value: 'active', label: t('activo') },
            { value: 'inactive', label: t('inactivo') },
        ],
        [t],
    );

    const preview = useMemo(
        () => patternPreview(mode === 'create' ? form.data.segments : (initial?.segments ?? [])),
        [mode, form.data.segments, initial?.segments],
    );

    const addSegment = (type: NumberingSegmentType) => {
        if (form.data.segments.length >= maxSegments) {
            return;
        }

        form.setData('segments', [
            ...form.data.segments,
            { uid: nextUid.current++, type, value: '', width: type === 'digits' ? '5' : '' },
        ]);
    };

    const updateSegment = (index: number, patch: Partial<SegmentDraft>) => {
        form.setData(
            'segments',
            form.data.segments.map((segment, i) => (i === index ? { ...segment, ...patch } : segment)),
        );
    };

    const moveSegment = (index: number, offset: -1 | 1) => {
        const target = index + offset;
        if (target < 0 || target >= form.data.segments.length) {
            return;
        }

        const next = [...form.data.segments];
        [next[index], next[target]] = [next[target]!, next[index]!];
        form.setData('segments', next);
    };

    const removeSegment = (index: number) => {
        form.setData(
            'segments',
            form.data.segments.filter((_, i) => i !== index),
        );
    };

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        if (mode === 'edit') {
            form.transform((data) => ({
                name: data.name,
                status: data.status,
                is_default: data.is_default,
            }));
            form.put(submitUrl, { preserveScroll: true });

            return;
        }

        form.transform((data) => ({
            name: data.name,
            status: data.status,
            segments: data.segments.map((segment): NumberingSegment => {
                if (segment.type === 'text') {
                    return { type: 'text', value: segment.value };
                }
                if (segment.type === 'digits') {
                    return { type: 'digits', width: Number(segment.width) };
                }

                return { type: 'year' };
            }),
        }));
        form.post(submitUrl);
    };

    return (
        <FormHelpScope value="product_patterns">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
                data-mode={mode}
            >
                <Field
                    label={t('nombre')}
                    htmlFor="product-pattern-name"
                    fieldKey="name"
                    error={form.errors.name}
                    required
                >
                    <Input
                        id="product-pattern-name"
                        value={form.data.name}
                        maxLength={255}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                </Field>

                <div className="flex flex-wrap items-start gap-x-8 gap-y-3">
                    <Field
                        label={t('estado')}
                        htmlFor="product-pattern-status"
                        fieldKey="status"
                        error={form.errors.status}
                        className="w-full md:w-[30%]"
                    >
                        <Select
                            id="product-pattern-status"
                            options={statusOptions}
                            value={form.data.status}
                            onChange={(value) => form.setData('status', value as ProductPatternStatus)}
                            placeholder={t('elegir')}
                        />
                    </Field>

                    {mode === 'edit' ? (
                        <Field
                            label={t('por_defecto')}
                            htmlFor="product-pattern-is-default"
                            fieldKey="is_default"
                            error={form.errors.is_default}
                            tipAlign="center"
                            className="w-auto"
                        >
                            <Switch
                                id="product-pattern-is-default"
                                className="mt-1.5"
                                checked={form.data.is_default}
                                onCheckedChange={(checked) => form.setData('is_default', checked)}
                            />
                        </Field>
                    ) : null}
                </div>

                <Field
                    label={t('segmentos')}
                    htmlFor="product-pattern-segments"
                    fieldKey="segments"
                    error={errors.segments}
                    help={mode === 'edit' ? t('segmentos_inmutables') : undefined}
                    required={mode === 'create'}
                >
                    {mode === 'create' ? (
                        <div id="product-pattern-segments" className="space-y-2">
                            {form.data.segments.map((segment, index) => {
                                const valueError = errors[`segments.${index}.value`];
                                const widthError = errors[`segments.${index}.width`];
                                const typeError = errors[`segments.${index}.type`];

                                return (
                                    <div
                                        key={segment.uid}
                                        className="flex flex-wrap items-start gap-3 rounded-lg border border-slate-200 p-3"
                                        data-testid={`product-pattern-segment-${index}`}
                                    >
                                        <span className="w-20 pt-2 text-sm font-medium text-slate-700">
                                            {t(SEGMENT_LABEL_KEYS[segment.type])}
                                        </span>

                                        <div className="min-w-0 flex-1 space-y-1">
                                            {segment.type === 'text' ? (
                                                <Input
                                                    id={`product-pattern-segment-${index}-value`}
                                                    aria-label={t('valor')}
                                                    className="max-w-xs"
                                                    value={segment.value}
                                                    maxLength={limits?.max_text_length ?? 30}
                                                    onChange={(e) => updateSegment(index, { value: e.target.value })}
                                                />
                                            ) : null}
                                            {segment.type === 'digits' ? (
                                                <NumberInput
                                                    id={`product-pattern-segment-${index}-width`}
                                                    aria-label={t('segmento_digitos_ancho')}
                                                    inputMode="numeric"
                                                    className="w-24"
                                                    maxLength={2}
                                                    value={segment.width}
                                                    onChange={(value) => updateSegment(index, { width: value })}
                                                />
                                            ) : null}
                                            {segment.type === 'year' ? (
                                                <p className="pt-2 font-mono text-sm text-slate-500">
                                                    {new Date().getFullYear()}
                                                </p>
                                            ) : null}
                                            {valueError || widthError || typeError ? (
                                                <p className="text-sm text-red-600">
                                                    {valueError ?? widthError ?? typeError}
                                                </p>
                                            ) : null}
                                        </div>

                                        <div className="flex items-center gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t('subir')}
                                                title={t('subir')}
                                                disabled={index === 0}
                                                onClick={() => moveSegment(index, -1)}
                                            >
                                                <ArrowUp className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t('bajar')}
                                                title={t('bajar')}
                                                disabled={index === form.data.segments.length - 1}
                                                onClick={() => moveSegment(index, 1)}
                                            >
                                                <ArrowDown className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t('quitar')}
                                                title={t('quitar')}
                                                onClick={() => removeSegment(index)}
                                            >
                                                <X className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </div>
                                );
                            })}

                            <div className="flex flex-wrap gap-2">
                                {(
                                    [
                                        ['text', 'segmento_anadir_texto'],
                                        ['digits', 'segmento_anadir_digitos'],
                                        ['year', 'segmento_anadir_anio'],
                                    ] as const
                                ).map(([type, labelKey]) => (
                                    <Button
                                        key={type}
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        disabled={form.data.segments.length >= maxSegments}
                                        onClick={() => addSegment(type)}
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        {t(labelKey)}
                                    </Button>
                                ))}
                            </div>
                        </div>
                    ) : (
                        <ul id="product-pattern-segments" className="flex flex-wrap gap-2">
                            {(initial?.segments ?? []).map((segment, index) => (
                                <li
                                    key={index}
                                    className="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-sm text-slate-700"
                                >
                                    {t(SEGMENT_LABEL_KEYS[segment.type])}
                                    {segment.type === 'text' ? (
                                        <span className="ml-1 font-mono">«{segment.value}»</span>
                                    ) : null}
                                    {segment.type === 'digits' ? (
                                        <span className="ml-1 font-mono">×{segment.width}</span>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    )}
                </Field>

                <Field label={t('vista_previa')} htmlFor="product-pattern-preview" fieldKey="preview">
                    <output
                        id="product-pattern-preview"
                        className="block min-h-9 rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-800"
                    >
                        {preview || '—'}
                    </output>
                </Field>

                <FormActions>
                    <Button type="button" variant="secondary" onClick={() => router.visit(INDEX_URL)}>
                        {t('cancelar')}
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>
        </FormHelpScope>
    );
}
