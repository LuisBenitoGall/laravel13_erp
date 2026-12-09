import {
    closestCenter,
    DndContext,
    KeyboardCode,
    KeyboardSensor,
    PointerSensor,
    useDraggable,
    useDroppable,
    useSensor,
    useSensors,
    type Announcements,
    type ClientRect as DndClientRect,
    type DragEndEvent,
    type DragOverEvent,
    type KeyboardCoordinateGetter,
    type UniqueIdentifier,
} from '@dnd-kit/core';
import { router } from '@inertiajs/react';
import { GripVertical } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { putJson } from '@/lib/http';
import { cn } from '@/lib/utils';

export type ReorderableFunctionality = {
    id: number;
    name: string;
    label_text: string;
};

type Props = {
    moduleId: number;
    /** Set completo del módulo (no eliminadas) en el orden de menú actual. */
    functionalities: ReorderableFunctionality[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: () => void;
};

type DropSide = 'before' | 'after';

/** Flechas arriba/abajo saltan de tarjeta en tarjeta (lista vertical con `@dnd-kit/core`). */
const verticalListCoordinates: KeyboardCoordinateGetter = (event, { context }) => {
    if (event.code !== KeyboardCode.Down && event.code !== KeyboardCode.Up) {
        return undefined;
    }

    event.preventDefault();
    const { collisionRect, droppableRects, droppableContainers } = context;

    if (!collisionRect) {
        return undefined;
    }

    let target: DndClientRect | undefined;

    for (const container of droppableContainers.getEnabled()) {
        const rect = droppableRects.get(container.id);
        if (!rect) {
            continue;
        }

        const isInDirection =
            event.code === KeyboardCode.Down
                ? rect.top > collisionRect.top
                : rect.top < collisionRect.top;
        const isCloser =
            target === undefined ||
            Math.abs(rect.top - collisionRect.top) < Math.abs(target.top - collisionRect.top);

        if (isInDirection && isCloser) {
            target = rect;
        }
    }

    return target ? { x: target.left, y: target.top } : undefined;
};

function moveItem(ids: number[], from: number, to: number): number[] {
    const next = [...ids];
    const [moved] = next.splice(from, 1);
    next.splice(to, 0, moved);

    return next;
}

function displayLabel(functionality: ReorderableFunctionality): string {
    return functionality.label_text.trim() !== '' ? functionality.label_text : functionality.name;
}

function ReorderCard({
    functionality,
    dropSide,
    disabled,
}: {
    functionality: ReorderableFunctionality;
    dropSide: DropSide | null;
    disabled: boolean;
}) {
    const { t } = useTranslation();
    const label = displayLabel(functionality);
    const {
        attributes,
        listeners,
        setNodeRef: setDraggableRef,
        setActivatorNodeRef,
        transform,
        isDragging,
    } = useDraggable({ id: functionality.id, disabled });
    const { setNodeRef: setDroppableRef } = useDroppable({ id: functionality.id });

    return (
        <li
            ref={(node) => {
                setDraggableRef(node);
                setDroppableRef(node);
            }}
            style={transform ? { transform: `translate3d(0, ${transform.y}px, 0)` } : undefined}
            className={cn(
                'relative flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-2 text-sm text-slate-800',
                'has-[button:focus-visible]:ring-2 has-[button:focus-visible]:ring-brand/40',
                isDragging && 'z-10 scale-[1.02] shadow-lg',
            )}
            data-testid={`functionality-reorder-card-${functionality.id}`}
        >
            {dropSide ? (
                <span
                    aria-hidden
                    className={cn(
                        'pointer-events-none absolute inset-x-1 h-0.5 rounded-full bg-brand',
                        dropSide === 'before' ? '-top-1.5' : '-bottom-1.5',
                    )}
                />
            ) : null}
            <button
                type="button"
                ref={setActivatorNodeRef}
                {...attributes}
                {...listeners}
                aria-roledescription={t('funcionalidades_ordenar_arrastrable')}
                aria-label={t('funcionalidades_ordenar_mover', { label })}
                className={cn(
                    'inline-flex size-8 shrink-0 touch-none select-none items-center justify-center rounded-md text-slate-500',
                    'hover:bg-slate-100 focus-visible:bg-slate-100 focus-visible:outline-none',
                    isDragging ? 'cursor-grabbing' : 'cursor-grab',
                )}
            >
                <GripVertical className="size-4" aria-hidden />
            </button>
            <span className="min-w-0 flex-1 truncate">{label}</span>
        </li>
    );
}

function ReorderList({
    moduleId,
    functionalities,
    onCancel,
    onSaved,
    onDraggingChange,
}: {
    moduleId: number;
    functionalities: ReorderableFunctionality[];
    onCancel: () => void;
    onSaved: () => void;
    onDraggingChange: (dragging: boolean) => void;
}) {
    const { t } = useTranslation();
    const initialOrder = useMemo(() => functionalities.map((row) => row.id), [functionalities]);
    const byId = useMemo(
        () => new Map(functionalities.map((row) => [row.id, row])),
        [functionalities],
    );
    const [order, setOrder] = useState<number[]>(initialOrder);
    const [activeId, setActiveId] = useState<number | null>(null);
    const [overId, setOverId] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: verticalListCoordinates }),
    );

    const total = order.length;
    const isDirty = order.join(',') !== initialOrder.join(',');

    function labelOf(id: UniqueIdentifier): string {
        const row = byId.get(Number(id));

        return row ? displayLabel(row) : '';
    }

    function positionOf(id: UniqueIdentifier): number {
        return order.indexOf(Number(id)) + 1;
    }

    const announcements: Announcements = {
        onDragStart: ({ active }) =>
            t('funcionalidades_ordenar_cogida', {
                label: labelOf(active.id),
                position: positionOf(active.id),
                total,
            }),
        onDragOver: ({ active, over }) =>
            over
                ? t('funcionalidades_ordenar_sobre', {
                      label: labelOf(active.id),
                      position: positionOf(over.id),
                      total,
                  })
                : undefined,
        onDragEnd: ({ active, over }) =>
            over
                ? t('funcionalidades_ordenar_soltada', {
                      label: labelOf(active.id),
                      position: positionOf(over.id),
                      total,
                  })
                : t('funcionalidades_ordenar_cancelada', { label: labelOf(active.id) }),
        onDragCancel: ({ active }) =>
            t('funcionalidades_ordenar_cancelada', { label: labelOf(active.id) }),
    };

    function resetDrag() {
        setActiveId(null);
        setOverId(null);
        onDraggingChange(false);
    }

    function handleDragOver(event: DragOverEvent) {
        setOverId(event.over ? Number(event.over.id) : null);
    }

    function handleDragEnd(event: DragEndEvent) {
        const { active, over } = event;
        resetDrag();

        if (!over || active.id === over.id) {
            return;
        }

        const from = order.indexOf(Number(active.id));
        const to = order.indexOf(Number(over.id));

        if (from === -1 || to === -1) {
            return;
        }

        setOrder((current) => moveItem(current, from, to));
    }

    function dropSideFor(id: number): DropSide | null {
        if (activeId === null || overId === null || overId !== id || activeId === id) {
            return null;
        }

        return order.indexOf(overId) > order.indexOf(activeId) ? 'after' : 'before';
    }

    async function save() {
        setSaving(true);

        try {
            await putJson(`/admin/settings/modules/${moduleId}/functionalities/reorder`, {
                ordered_ids: order,
            });
        } catch (error) {
            toast.error(error instanceof Error ? error.message : String(error));
            setSaving(false);

            return;
        }

        toast.success(t('funcionalidades_orden_actualizado'));
        onSaved();
        router.reload({ only: ['functionalities', 'menu'] });
    }

    return (
        <>
            {total === 0 ? (
                <p className="text-sm text-slate-600">{t('funcionalidades_ordenar_vacio')}</p>
            ) : (
                <DndContext
                    sensors={sensors}
                    collisionDetection={closestCenter}
                    accessibility={{
                        announcements,
                        screenReaderInstructions: {
                            draggable: t('funcionalidades_ordenar_instrucciones'),
                        },
                    }}
                    onDragStart={(event) => {
                        setActiveId(Number(event.active.id));
                        onDraggingChange(true);
                    }}
                    onDragOver={handleDragOver}
                    onDragEnd={handleDragEnd}
                    onDragCancel={resetDrag}
                >
                    <ol className="-mx-1 flex max-h-[60vh] flex-col gap-2 overflow-y-auto p-1">
                        {order.map((id) => {
                            const functionality = byId.get(id);

                            return functionality ? (
                                <ReorderCard
                                    key={id}
                                    functionality={functionality}
                                    dropSide={dropSideFor(id)}
                                    disabled={saving}
                                />
                            ) : null;
                        })}
                    </ol>
                </DndContext>
            )}
            <DialogFooter>
                <Button type="button" variant="secondary" onClick={onCancel} disabled={saving}>
                    {t('cancelar')}
                </Button>
                <Button type="button" onClick={save} disabled={saving || !isDirty || total === 0}>
                    {t('guardar')}
                </Button>
            </DialogFooter>
        </>
    );
}

/** Modal de reordenado de Functionalities del Module (Edit → ActionBar). */
export default function FunctionalitiesReorderDialog({
    moduleId,
    functionalities,
    open,
    onOpenChange,
    onSaved,
}: Props) {
    const { t } = useTranslation();
    const [dragging, setDragging] = useState(false);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    setDragging(false);
                }
                onOpenChange(next);
            }}
        >
            <DialogContent
                onEscapeKeyDown={(event) => {
                    // Escape durante un arrastre cancela el arrastre, no cierra el modal.
                    if (dragging) {
                        event.preventDefault();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{t('funcionalidades_ordenar')}</DialogTitle>
                    <DialogDescription>{t('funcionalidades_ordenar_ayuda')}</DialogDescription>
                </DialogHeader>
                <ReorderList
                    moduleId={moduleId}
                    functionalities={functionalities}
                    onCancel={() => onOpenChange(false)}
                    onSaved={() => {
                        onOpenChange(false);
                        onSaved();
                    }}
                    onDraggingChange={setDragging}
                />
            </DialogContent>
        </Dialog>
    );
}
