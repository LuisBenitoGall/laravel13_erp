import { usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, X, type LucideIcon } from 'lucide-react';
import {
    createElement,
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
    type ReactNode,
} from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { useTranslation } from 'react-i18next';
import {
    TabulatorFull as Tabulator,
    type CellComponent,
    type ColumnDefinition,
    type RowComponent,
} from 'tabulator-tables';

import ConfirmDialog from '@/Components/Feedback/ConfirmDialog';
import {
    createDateRangeHeaderFilter,
    isActiveDateRangeValue,
} from '@/Components/Table/dateRangeHeaderFilter';
import {
    buildTableEndpointUrl,
    isActiveTableFilter,
    tableFiltersForRequest,
    type AdvancedFilterMode,
    type TableFilter,
    type TableQuery,
} from '@/Components/Table/tableFilters';
import { Button } from '@/Components/ui/button';
import { readTableState, writeTableState } from '@/lib/tablePersistence';
import { cn } from '@/lib/utils';
import { toast } from 'sonner';
import '../../../css/tabulator-erp.css';

/** Ancho columna Acciones: padding + slots (toggle ~40px, botón ~36px). */
const ACTIONS_COL_PADDING = 16;
const ACTIONS_SLOT_TOGGLE = 40;
const ACTIONS_SLOT_BUTTON = 36;
const ACTIONS_DEFAULT_SLOTS = 4;

const ACTIONS_TRASH_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>';

const ACTIONS_PENCIL_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';

function actionsColumnWidth(slots: number): number {
    const safeSlots = Math.max(1, slots);
    const toggles = Math.min(1, safeSlots);
    const buttons = Math.max(0, safeSlots - toggles);

    return ACTIONS_COL_PADDING + toggles * ACTIONS_SLOT_TOGGLE + buttons * ACTIONS_SLOT_BUTTON;
}

export type ColumnDef = ColumnDefinition & {
    field?: string;
    headerFilterKind?: 'string' | 'select' | 'date' | 'number';
    headerFilterValues?: Record<string, string>;
    /**
     * Tipo semántico del valor. Fechas y números: cabecera centrada + valor
     * a la derecha (siempre). `headerFilterKind: 'date'|'number'` implica el
     * valueKind correspondiente.
     */
    valueKind?: 'string' | 'date' | 'number';
};

export type RowAction<T = Record<string, unknown>> = {
    id: string;
    labelKey: string;
    /** default = botón icono; toggle = switch a la izquierda (activar/desactivar). */
    kind?: 'button' | 'toggle';
    icon?: LucideIcon;
    /** Clases extra del icono (p. ej. estrella featured rellena). */
    iconClassName?: string;
    onClick?: (row: T, ctx: RowActionContext<T>) => void | Promise<void>;
    /**
     * Toggle: estado actual. Tras éxito puede devolver patch de fila
     * (p. ej. `{ status: 'active' }`) para actualizar Tabulator sin recarga.
     */
    checked?: boolean;
    onToggle?: (
        row: T,
        checked: boolean,
    ) => void | Promise<void | Partial<T> | Record<string, unknown>>;
    confirm?: boolean | { titleKey?: string; descriptionKey?: string };
    variant?: 'default' | 'danger';
};

/**
 * Persistencia async de fila: actualizar Tabulator in situ, sin remontar
 * la tabla ni recargar la vista Inertia.
 */
export type RowActionContext<T = Record<string, unknown>> = {
    updateRow: (patch: Partial<T> | Record<string, unknown>) => Promise<void>;
    updateMatchingRows: (
        match: (row: T) => boolean,
        patch: Partial<T> | Record<string, unknown>,
    ) => Promise<void>;
    removeRow: () => Promise<void>;
};

/**
 * Acciones masivas opt-in. Ausente o [] → sin checkbox ni dropdown.
 * Header «seleccionar todo» = todos los ids de la consulta filtrada (no solo la página).
 */
export type MassAction<T = Record<string, unknown>> = {
    id: string;
    labelKey: string;
    confirm?: boolean | { titleKey?: string; descriptionKey?: string };
    variant?: 'default' | 'danger';
    onAction: (rows: T[]) => void | Promise<void>;
};

/**
 * Filas anidadas opt-in (Nested Tables). Ausente = listado plano.
 * Obligatorios: load, columns, emptyLabelKey, expandLabelKey.
 */
export type NestedRowsConfig<T extends object, U extends object> = {
    load: (row: T) => Promise<U[]>;
    columns: ColumnDef[];
    rowActions?: (nested: U, parent: T) => Array<RowAction<U> | false>;
    emptyLabelKey: string;
    expandLabelKey: string;
    accordion?: boolean;
    reloadNonce?: number;
};

function rowIdOf(row: object): string {
    const id = (row as { id?: unknown }).id;

    return id === undefined || id === null ? '' : String(id);
}

/**
 * Parchea la fila y reformatea: `row.update` solo redibuja celdas cuyo
 * `field` cambió; Acciones usa `field: 'acciones'` y quedaría obsoleta.
 */
async function patchRowAndReformat(
    row: RowComponent,
    patch: object,
): Promise<void> {
    await row.update(patch);
    row.reformat();
}

function actionIconHtml<T>(action: RowAction<T>): string {
    if (action.icon) {
        return renderToStaticMarkup(
            createElement(action.icon, {
                size: 14,
                strokeWidth: 2,
                'aria-hidden': true,
                className: action.iconClassName,
            }),
        );
    }

    if (action.variant === 'danger') {
        return ACTIONS_TRASH_SVG;
    }

    return ACTIONS_PENCIL_SVG;
}

/**
 * Tabulator fija `.tabulator-tableholder` a la altura previa. Nested Tables
 * hace crecer la fila y el holder recorta con scroll interno. Recalcular
 * deja crecer la tabla; el único scroll queda en la página.
 */
function syncTabulatorHolderHeight(tableRoot: HTMLElement | null): void {
    if (!tableRoot) {
        return;
    }

    const holder = tableRoot.querySelector(':scope > .tabulator-tableholder');

    if (!(holder instanceof HTMLElement)) {
        return;
    }

    holder.style.height = '';
    holder.style.height = `${holder.scrollHeight}px`;
}

function syncFooterTotal(host: HTMLElement | null, label: string): void {
    if (!host) {
        return;
    }

    const footer = host.querySelector('.tabulator-footer');

    if (!(footer instanceof HTMLElement)) {
        return;
    }

    let node = footer.querySelector('.server-table-total');

    if (!(node instanceof HTMLElement)) {
        node = document.createElement('span');
        node.className = 'server-table-total';
        footer.insertBefore(node, footer.firstChild);
    }

    node.textContent = label;
}

export type { AdvancedFilterMode, TableFilter };

type AuthPage = {
    auth: { user: { id: number; name: string; email: string } | null };
};

const PAGE_SIZE_OPTIONS = [10, 25, 50, 100];

function filterTypeForKind(kind: ColumnDef['headerFilterKind']): string {
    if (kind === 'date') {
        return 'date_between';
    }

    if (kind === 'select' || kind === 'number') {
        return '=';
    }

    return 'like';
}

function resolvedValueKind(col: ColumnDef): ColumnDef['valueKind'] {
    if (col.valueKind) {
        return col.valueKind;
    }

    if (col.headerFilterKind === 'date') {
        return 'date';
    }

    if (col.headerFilterKind === 'number') {
        return 'number';
    }

    return undefined;
}

function isRightAlignedValue(col: ColumnDef): boolean {
    const kind = resolvedValueKind(col);

    return kind === 'date' || kind === 'number';
}

const NESTED_HOLDER_CLASS = 'tabulator-nested-holder';

function nestedColumnDefinitions(columns: ColumnDef[]): ColumnDefinition[] {
    return columns
        .filter((col) => col.field && col.field !== 'acciones')
        .map((col) => {
            const definition: ColumnDefinition = {
                ...col,
                headerSort: false,
            };

            if (isRightAlignedValue(col)) {
                definition.hozAlign = 'right';
                definition.headerHozAlign = 'center';
            }

            return definition;
        });
}

function buildNestedTabulatorOptions(
    data: object[],
    columns: ColumnDefinition[],
    langs: Record<string, unknown>,
): Record<string, unknown> {
    return {
        data,
        columns,
        layout: 'fitColumns',
        langs,
        locale: true,
    };
}

function buildTabulatorLang(t: (key: string) => string): Record<string, unknown> {
    const ui = {
        columns: {
            name: t('nombre'),
        },
        data: {
            loading: t('cargando'),
            error: t('error_carga'),
        },
        pagination: {
            page_size: t('mostrar_registros'),
            page_title: t('mostrar'),
            first: t('primera'),
            first_title: t('primera_pagina'),
            last: t('ultima'),
            last_title: t('ultima_pagina'),
            prev: t('anterior'),
            prev_title: t('pagina_anterior'),
            next: t('siguiente'),
            next_title: t('pagina_siguiente'),
            all: t('todos'),
            counter: {
                showing: t('mostrando'),
                of: t('de'),
                rows: t('filas'),
                pages: t('paginas'),
            },
        },
        headerFilters: {
            default: t('filtrar_columna'),
        },
    };

    return {
        default: ui,
        es: ui,
        en: ui,
        ca: ui,
    };
}

type ServerTableProps<T extends object, U extends object = Record<string, unknown>> = {
    endpoint: string;
    columns: ColumnDef[];
    persistKey?: string;
    exportable?: boolean;
    rowActions?: (row: T) => Array<RowAction<T> | false | null | undefined>;
    /**
     * Opt-in: lista dinámica de acciones masivas (checkbox 1ª col + dropdown
     * a la izquierda de «Mostrar/ocultar columnas»). Alcance = página actual.
     */
    massActions?: MassAction<T>[];
    /** Techo de controles en Acciones para el ancho (default 4 = Countries). */
    actionsColumnSlots?: number;
    /**
     * Opt-in Nested Tables: Tabulator hija bajo la fila madre.
     * Sin prop = listado plano. Chevron = único disparador.
     */
    nestedRows?: NestedRowsConfig<T, U>;
    pageSize?: number;
    className?: string;
    toolbarExtra?: ReactNode;
    /**
     * Opt-in: botón «Filtros avanzados» a la izquierda de columnas.
     * Sin prop = sin botón (p. ej. Modules Index).
     */
    onOpenAdvancedSearch?: () => void;
    /**
     * Meta de chips «Filtrado por:» (solo avanzados). Sin prop o sin activos = sin franja/badge.
     */
    advancedFilterChips?: Record<
        string,
        {
            label: string;
            formatValue?: (value: unknown) => string;
        }
    >;
    /** Callback al dismiss de un chip (lista sin ese field, o undefined si queda vacía). */
    onAdvancedFiltersChange?: (filters: TableFilter[] | undefined) => void;
    /**
     * R-FE-10: al cambiar, recarga datos in situ (`setData`) sin remontar la tabla.
     */
    reloadNonce?: number;
} & (
    | {
          advancedFilters?: undefined;
          advancedFilterMode?: undefined;
      }
    | {
          /**
           * Lista del modal. `undefined` = aún no ha aplicado (solo cabecera).
           * Un array, vacío incluido, ya escribió en el canal `filter`.
           */
          advancedFilters?: TableFilter[];
          /** `merge` concatena; `replace` deja solo el modal. */
          advancedFilterMode: AdvancedFilterMode;
      }
);

export default function ServerTable<
    T extends object = Record<string, unknown>,
    U extends object = Record<string, unknown>,
>({
    endpoint,
    columns,
    persistKey,
    exportable = false,
    rowActions,
    massActions,
    actionsColumnSlots = ACTIONS_DEFAULT_SLOTS,
    nestedRows,
    pageSize: initialPageSize = 25,
    className,
    toolbarExtra,
    onOpenAdvancedSearch,
    advancedFilterChips,
    onAdvancedFiltersChange,
    advancedFilters,
    advancedFilterMode,
    reloadNonce = 0,
}: ServerTableProps<T, U>) {
    const { t, i18n } = useTranslation();
    const { auth } = usePage<AuthPage>().props;
    const userId = auth.user?.id ?? null;
    const ref = useRef<HTMLDivElement>(null);
    const tableRef = useRef<Tabulator | null>(null);
    const lastTotalRef = useRef(0);
    const headerFiltersRef = useRef<TableFilter[]>([]);
    const filtersRef = useRef<TableFilter[]>([]);
    const advancedFiltersRef = useRef(advancedFilters);
    const advancedFilterModeRef = useRef(advancedFilterMode);
    const skipAdvancedReload = useRef(true);
    const skipReloadNonce = useRef(true);
    const sortRef = useRef<Array<{ field: string; dir: string }>>([]);
    const selectedIdsRef = useRef<Set<string>>(new Set());
    const headerSelectRef = useRef<HTMLInputElement | null>(null);
    const selectionFiltersKeyRef = useRef<string>('');
    const selectingAllRef = useRef(false);
    const nestedRowsRef = useRef(nestedRows);
    const nestedTableRef = useRef<Tabulator | null>(null);
    const nestedMountedRowIdRef = useRef<string | null>(null);
    const expandedIdRef = useRef<string | null>(null);
    const nestedDataRef = useRef<U[] | null>(null);
    const nestedLoadingRef = useRef(false);
    const nestedParentRef = useRef<T | null>(null);
    const nestedLoadTokenRef = useRef(0);
    const nestedHolderSyncRef = useRef(false);
    const skipNestedReloadNonce = useRef(true);
    const reloadInPlaceRef = useRef(false);
    const toggleNestedRef = useRef<(rowData: T, row: RowComponent) => void>(() => {});
    const formatNestedRowRef = useRef<(row: RowComponent) => void>(() => {});
    const closeNestedRef = useRef<(reformat: boolean) => void>(() => {});

    const persisted = useMemo(
        () => (persistKey ? readTableState(persistKey, userId) : null),
        [persistKey, userId],
    );

    const [pageSize, setPageSize] = useState(persisted?.pageSize ?? initialPageSize);
    const [hiddenColumns, setHiddenColumns] = useState<string[]>(persisted?.hiddenColumns ?? []);
    const [columnsOpen, setColumnsOpen] = useState(false);
    const [massOpen, setMassOpen] = useState(false);
    const [selectedCount, setSelectedCount] = useState(0);
    const [pendingDelete, setPendingDelete] = useState<{
        titleKey: string;
        descriptionKey?: string;
        confirmLabelKey: string;
        destructive: boolean;
        onConfirm: () => void;
    } | null>(null);

    const massActionsEnabled = Boolean(massActions && massActions.length > 0);

    const clearSelection = useCallback(() => {
        selectedIdsRef.current = new Set();
        setSelectedCount(0);
        if (headerSelectRef.current) {
            headerSelectRef.current.checked = false;
            headerSelectRef.current.indeterminate = false;
        }
        tableRef.current?.getRows('active').forEach((row) => {
            const el = row.getElement().querySelector('input[data-mass-select]');
            if (el instanceof HTMLInputElement) {
                el.checked = false;
            }
        });
    }, []);

    const syncPageCheckboxes = useCallback(() => {
        tableRef.current?.getRows('active').forEach((row) => {
            const id = rowIdOf(row.getData() as object);
            const el = row.getElement().querySelector('input[data-mass-select]');
            if (el instanceof HTMLInputElement) {
                el.checked = id !== '' && selectedIdsRef.current.has(id);
            }
        });
    }, []);

    const syncHeaderSelectState = useCallback(() => {
        const rows = tableRef.current?.getRows('active') ?? [];
        const ids = rows.map((row) => rowIdOf(row.getData() as object)).filter(Boolean);
        const selectedOnPage = ids.filter((id) => selectedIdsRef.current.has(id)).length;
        const header = headerSelectRef.current;
        const totalSelected = selectedIdsRef.current.size;

        if (!header) {
            return;
        }

        if (totalSelected === 0 || ids.length === 0) {
            header.checked = false;
            header.indeterminate = false;

            return;
        }

        // Toda la página marcada y hay ids fuera de ella → select-all de consulta.
        if (selectedOnPage === ids.length && totalSelected >= ids.length) {
            header.checked = true;
            header.indeterminate = false;

            return;
        }

        header.checked = false;
        header.indeterminate = selectedOnPage > 0 || totalSelected > 0;
    }, []);

    const setSelection = useCallback(
        (next: Set<string>) => {
            selectedIdsRef.current = next;
            setSelectedCount(next.size);
            syncPageCheckboxes();
            syncHeaderSelectState();
        },
        [syncHeaderSelectState, syncPageCheckboxes],
    );

    const dataColumns = useMemo(
        () => (columns ?? []).filter((c) => c.field && c.field !== 'acciones'),
        [columns],
    );

    const persist = useCallback(
        (nextHidden: string[], nextSize: number) => {
            if (!persistKey) {
                return;
            }

            writeTableState(persistKey, userId, {
                hiddenColumns: nextHidden,
                pageSize: nextSize,
            });
        },
        [persistKey, userId],
    );

    const nestedRowsEnabled = nestedRows !== undefined;
    const nestedExpandLabelKey = nestedRows?.expandLabelKey ?? '';

    const destroyNestedTable = useCallback(() => {
        if (nestedTableRef.current) {
            nestedTableRef.current.destroy();
            nestedTableRef.current = null;
        }
        nestedMountedRowIdRef.current = null;
    }, []);

    const findRowById = useCallback((id: string): RowComponent | undefined => {
        return tableRef.current?.getRows().find((row) => rowIdOf(row.getData() as object) === id);
    }, []);

    const closeNested = useCallback(
        (reformat: boolean) => {
            const previousId = expandedIdRef.current;
            nestedLoadTokenRef.current += 1;
            destroyNestedTable();
            expandedIdRef.current = null;
            nestedDataRef.current = null;
            nestedLoadingRef.current = false;
            nestedParentRef.current = null;

            if (reformat && previousId) {
                findRowById(previousId)?.reformat();
            }
        },
        [destroyNestedTable, findRowById],
    );

    const renderNestedActions = useCallback(
        (cell: CellComponent, nested: U, parent: T): HTMLElement => {
            const wrap = document.createElement('div');
            wrap.className = 'tabulator-actions-wrap';
            const config = nestedRowsRef.current;
            const actions = (config?.rowActions?.(nested, parent) ?? []).filter(
                (action): action is RowAction<U> => Boolean(action),
            );
            const ordered = [
                ...actions.filter((action) => action.variant !== 'danger'),
                ...actions.filter((action) => action.variant === 'danger'),
            ];

            for (const action of ordered) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.title = t(action.labelKey);
                btn.setAttribute('aria-label', t(action.labelKey));
                btn.className = cn(
                    'tabulator-actions-btn',
                    action.variant === 'danger' && 'tabulator-actions-btn-danger',
                );
                btn.innerHTML = actionIconHtml(action);
                btn.addEventListener('click', (event) => {
                    event.stopPropagation();

                    const ctx: RowActionContext<U> = {
                        updateRow: async (patch) => {
                            await patchRowAndReformat(cell.getRow(), patch);
                        },
                        updateMatchingRows: async (match, patch) => {
                            for (const other of cell.getTable().getRows('active')) {
                                const data = other.getData() as U;
                                if (match(data)) {
                                    await patchRowAndReformat(other, patch);
                                }
                            }
                        },
                        removeRow: async () => {
                            await cell.getRow().delete();
                        },
                    };

                    const runClick = (): void => {
                        btn.disabled = true;
                        void Promise.resolve(action.onClick?.(nested, ctx)).finally(() => {
                            btn.disabled = false;
                        });
                    };

                    if (action.confirm) {
                        const titleKey =
                            typeof action.confirm === 'object'
                                ? (action.confirm.titleKey ?? 'confirmar_eliminar')
                                : 'confirmar_eliminar';
                        const descriptionKey =
                            typeof action.confirm === 'object'
                                ? action.confirm.descriptionKey
                                : undefined;
                        setPendingDelete({
                            titleKey,
                            descriptionKey,
                            confirmLabelKey: 'eliminar',
                            destructive: action.variant === 'danger',
                            onConfirm: runClick,
                        });

                        return;
                    }

                    runClick();
                });
                wrap.appendChild(btn);
            }

            return wrap;
        },
        [t],
    );

    const syncNestedHolders = useCallback((row: RowComponent) => {
        row.normalizeHeight();
        syncTabulatorHolderHeight(row.getTable().element);

        const nestedRoot = row
            .getElement()
            .querySelector(`:scope > .${NESTED_HOLDER_CLASS} .tabulator`);

        if (nestedRoot instanceof HTMLElement) {
            syncTabulatorHolderHeight(nestedRoot);
        }
    }, []);

    const scheduleNestedHolderSync = useCallback(
        (row: RowComponent) => {
            if (nestedHolderSyncRef.current) {
                return;
            }

            nestedHolderSyncRef.current = true;
            requestAnimationFrame(() => {
                nestedHolderSyncRef.current = false;
                syncNestedHolders(row);
                requestAnimationFrame(() => {
                    syncNestedHolders(row);
                });
            });
        },
        [syncNestedHolders],
    );

    const formatNestedRow = useCallback(
        (row: RowComponent) => {
            const config = nestedRowsRef.current;
            if (!config) {
                return;
            }

            const el = row.getElement();
            const rowId = rowIdOf(row.getData() as object);
            const existing = el.querySelector(`:scope > .${NESTED_HOLDER_CLASS}`);

            if (existing) {
                if (nestedMountedRowIdRef.current === rowId) {
                    destroyNestedTable();
                }
                existing.remove();
            }

            if (expandedIdRef.current !== rowId) {
                scheduleNestedHolderSync(row);

                return;
            }

            const holder = document.createElement('div');
            holder.className = NESTED_HOLDER_CLASS;
            holder.addEventListener('click', (event) => {
                event.stopPropagation();
            });

            if (nestedLoadingRef.current) {
                const loading = document.createElement('p');
                loading.textContent = t('cargando');
                holder.appendChild(loading);
                el.appendChild(holder);
                scheduleNestedHolderSync(row);

                return;
            }

            const data = nestedDataRef.current ?? [];

            if (data.length === 0) {
                const empty = document.createElement('p');
                empty.textContent = t(config.emptyLabelKey);
                holder.appendChild(empty);
                el.appendChild(holder);
                scheduleNestedHolderSync(row);

                return;
            }

            const tableHost = document.createElement('div');
            tableHost.className = 'tabulator-erp';
            holder.appendChild(tableHost);
            el.appendChild(holder);

            const parent = (nestedParentRef.current ?? row.getData()) as T;
            const nestedColumns = nestedColumnDefinitions(config.columns);

            if (config.rowActions) {
                nestedColumns.push({
                    title: t('acciones'),
                    field: 'acciones',
                    headerSort: false,
                    hozAlign: 'right',
                    headerHozAlign: 'center',
                    widthGrow: 0,
                    formatter: (cell: CellComponent) =>
                        renderNestedActions(cell, cell.getRow().getData() as U, parent),
                });
            }

            nestedTableRef.current = new Tabulator(
                tableHost,
                buildNestedTabulatorOptions(data, nestedColumns, buildTabulatorLang(t)) as ConstructorParameters<
                    typeof Tabulator
                >[1],
            );
            nestedMountedRowIdRef.current = rowId;
            nestedTableRef.current.on('tableBuilt', () => {
                scheduleNestedHolderSync(row);
            });
            scheduleNestedHolderSync(row);
        },
        [destroyNestedTable, renderNestedActions, scheduleNestedHolderSync, t],
    );

    const toggleNested = useCallback(
        (rowData: T, row: RowComponent) => {
            const config = nestedRowsRef.current;
            if (!config) {
                return;
            }

            const id = rowIdOf(rowData);
            if (!id) {
                return;
            }

            if (expandedIdRef.current === id) {
                closeNested(true);

                return;
            }

            const accordion = config.accordion !== false;
            if (accordion && expandedIdRef.current) {
                const previousId = expandedIdRef.current;
                destroyNestedTable();
                expandedIdRef.current = null;
                nestedDataRef.current = null;
                nestedLoadingRef.current = false;
                findRowById(previousId)?.reformat();
            }

            expandedIdRef.current = id;
            nestedLoadingRef.current = true;
            nestedDataRef.current = null;
            nestedParentRef.current = rowData;
            destroyNestedTable();
            row.reformat();

            const token = nestedLoadTokenRef.current + 1;
            nestedLoadTokenRef.current = token;

            void config
                .load(rowData)
                .then((data) => {
                    if (token !== nestedLoadTokenRef.current || expandedIdRef.current !== id) {
                        return;
                    }

                    nestedLoadingRef.current = false;
                    nestedDataRef.current = data;
                    row.reformat();
                })
                .catch((error: unknown) => {
                    if (token !== nestedLoadTokenRef.current) {
                        return;
                    }

                    const message =
                        error instanceof Error && error.message ? error.message : t('error_carga');
                    toast.error(message);
                    closeNested(true);
                });
        },
        [closeNested, destroyNestedTable, findRowById, t],
    );

    const reloadNestedIfOpen = useCallback(() => {
        const config = nestedRowsRef.current;
        const id = expandedIdRef.current;
        const parent = nestedParentRef.current;

        if (!config || !id || !parent) {
            return;
        }

        const row = findRowById(id);
        if (!row) {
            closeNested(false);

            return;
        }

        nestedLoadingRef.current = true;
        row.reformat();

        const token = nestedLoadTokenRef.current + 1;
        nestedLoadTokenRef.current = token;

        void config
            .load(parent)
            .then((data) => {
                if (token !== nestedLoadTokenRef.current || expandedIdRef.current !== id) {
                    return;
                }

                nestedLoadingRef.current = false;
                nestedDataRef.current = data;
                findRowById(id)?.reformat();
            })
            .catch((error: unknown) => {
                if (token !== nestedLoadTokenRef.current) {
                    return;
                }

                const message =
                    error instanceof Error && error.message ? error.message : t('error_carga');
                toast.error(message);
                closeNested(true);
            });
    }, [closeNested, findRowById, t]);

    const syncRequestFilters = useCallback(() => {
        filtersRef.current = tableFiltersForRequest(
            headerFiltersRef.current,
            advancedFiltersRef.current,
            advancedFilterModeRef.current,
        );

        return filtersRef.current;
    }, []);

    const requestUrl = useCallback(
        (query: TableQuery, filters: TableFilter[]) =>
            buildTableEndpointUrl(endpoint, query, filters, window.location.origin),
        [endpoint],
    );

    const selectAllMatchingQuery = useCallback(async (): Promise<boolean> => {
        selectingAllRef.current = true;
        try {
            const filters = syncRequestFilters();
            const url = requestUrl({ idsOnly: true, sort: sortRef.current }, filters);
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = (await response.json().catch(() => null)) as {
                ids?: Array<number | string>;
                total?: number;
                message?: string;
            } | null;

            if (!response.ok) {
                throw new Error(
                    payload?.message ?? t('exportacion_limite_filas', { max: 5000 }),
                );
            }

            const next = new Set(
                (payload?.ids ?? []).map((id) => String(id)).filter((id) => id !== ''),
            );
            selectionFiltersKeyRef.current = JSON.stringify(filters);
            setSelection(next);

            return next.size > 0;
        } catch (error) {
            const message =
                error instanceof Error && error.message
                    ? error.message
                    : t('exportacion_limite_filas', { max: 5000 });
            toast.error(message);
            clearSelection();

            return false;
        } finally {
            selectingAllRef.current = false;
        }
    }, [clearSelection, requestUrl, setSelection, syncRequestFilters, t]);

    const exportDownload = useCallback(
        (format: 'xlsx' | 'pdf') => {
            const filters = syncRequestFilters();

            window.location.assign(
                requestUrl({ exportFormat: format, sort: sortRef.current }, filters),
            );
        },
        [requestUrl, syncRequestFilters],
    );

    const tabulatorColumns = useMemo((): ColumnDefinition[] => {
        const cols: ColumnDefinition[] = [];

        if (massActionsEnabled) {
            cols.push({
                title: '',
                field: '_mass_select',
                headerSort: false,
                hozAlign: 'center',
                headerHozAlign: 'center',
                width: 44,
                minWidth: 44,
                widthGrow: 0,
                resizable: false,
                cssClass: 'tabulator-mass-select-col',
                titleFormatter: () => {
                    const input = document.createElement('input');
                    input.type = 'checkbox';
                    input.setAttribute('aria-label', t('acciones_masivas'));
                    headerSelectRef.current = input;
                    input.addEventListener('click', (event) => event.stopPropagation());
                    input.addEventListener('change', () => {
                        void (async () => {
                            if (!input.checked) {
                                clearSelection();

                                return;
                            }

                            input.disabled = true;
                            const ok = await selectAllMatchingQuery();
                            input.disabled = false;
                            if (!ok) {
                                input.checked = false;
                                input.indeterminate = false;
                            }
                        })();
                    });

                    return input;
                },
                formatter: (cell: CellComponent) => {
                    const rowData = cell.getRow().getData() as T;
                    const id = rowIdOf(rowData);
                    const input = document.createElement('input');
                    input.type = 'checkbox';
                    input.dataset.massSelect = '1';
                    input.checked = id !== '' && selectedIdsRef.current.has(id);
                    input.setAttribute('aria-label', t('acciones_masivas'));
                    input.addEventListener('click', (event) => event.stopPropagation());
                    input.addEventListener('change', () => {
                        if (!id) {
                            return;
                        }
                        const next = new Set(selectedIdsRef.current);
                        if (input.checked) {
                            next.add(id);
                        } else {
                            next.delete(id);
                        }
                        selectionFiltersKeyRef.current = JSON.stringify(
                            tableFiltersForRequest(
                                headerFiltersRef.current,
                                advancedFiltersRef.current,
                                advancedFilterModeRef.current,
                            ),
                        );
                        setSelection(next);
                    });

                    return input;
                },
            });
        }

        for (const col of dataColumns) {
            const field = col.field as string;
            const kind = col.headerFilterKind;
            const definition: ColumnDefinition = {
                ...col,
                visible: !hiddenColumns.includes(field),
            };

            if (isRightAlignedValue(col)) {
                definition.hozAlign = 'right';
                definition.headerHozAlign = 'center';
            }

            if (kind === 'string') {
                definition.headerFilter = 'input';
                definition.headerFilterPlaceholder = t('filtrar_columna');
            } else if (kind === 'select' && col.headerFilterValues) {
                definition.headerFilter = 'list';
                definition.headerFilterParams = {
                    values: { '': t('todos'), ...col.headerFilterValues },
                    clearable: true,
                };
            } else if (kind === 'date') {
                // Tabulator 6.5: editor nativo `date` = un solo día (y Luxon opcional).
                // Rango desde–hasta → custom headerFilter (dos input[type=date]).
                definition.headerFilter = createDateRangeHeaderFilter({
                    fromLabel: t('desde'),
                    toLabel: t('hasta'),
                    applyLabel: t('aplicar'),
                    clearLabel: t('limpiar'),
                    emptyLabel: t('filtrar_columna'),
                    locale: i18n.language,
                });
                definition.headerFilterLiveFilter = false;
            } else if (kind === 'number') {
                definition.headerFilter = 'input';
                definition.headerFilterPlaceholder = t('filtrar_columna');
            }

            cols.push(definition);
        }

        if (rowActions || nestedRowsEnabled) {
            const nestedSlot = nestedRowsEnabled ? 1 : 0;
            const slotsPadre = rowActions ? actionsColumnSlots : 0;
            const resolvedActionSlots = Math.max(
                rowActions ? actionsColumnSlots : nestedSlot,
                slotsPadre + nestedSlot,
            );

            cols.push({
                title: t('acciones'),
                field: 'acciones',
                headerSort: false,
                hozAlign: 'right',
                headerHozAlign: 'center',
                widthGrow: 0,
                width: actionsColumnWidth(resolvedActionSlots),
                cssClass: 'tabulator-actions-col',
                formatter: (cell: CellComponent) => {
                    const rowData = cell.getRow().getData() as T;
                    const actions = (rowActions?.(rowData) ?? []).filter((a): a is RowAction<T> =>
                        Boolean(a),
                    );
                    const toggles = actions.filter((a) => a.kind === 'toggle');
                    const buttons = actions.filter((a) => a.kind !== 'toggle');
                    const ordered = [
                        ...toggles,
                        ...buttons.filter((a) => a.variant !== 'danger'),
                        ...buttons.filter((a) => a.variant === 'danger'),
                    ];

                    const wrap = document.createElement('div');
                    wrap.className = 'tabulator-actions-wrap';

                    if (nestedRowsEnabled && nestedExpandLabelKey !== '') {
                        const expandLabel = t(nestedExpandLabelKey);
                        const expanded = expandedIdRef.current === rowIdOf(rowData);
                        const chevronBtn = document.createElement('button');
                        chevronBtn.type = 'button';
                        chevronBtn.title = expandLabel;
                        chevronBtn.setAttribute('aria-label', expandLabel);
                        chevronBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                        chevronBtn.className = 'tabulator-actions-btn';
                        chevronBtn.innerHTML = renderToStaticMarkup(
                            createElement(expanded ? ChevronDown : ChevronRight, {
                                size: 14,
                                strokeWidth: 2,
                                'aria-hidden': true,
                            }),
                        );
                        chevronBtn.addEventListener('click', (event) => {
                            event.stopPropagation();
                            toggleNestedRef.current(rowData, cell.getRow());
                        });
                        wrap.appendChild(chevronBtn);
                    }

                    for (const action of ordered) {
                        if (action.kind === 'toggle') {
                            const label = document.createElement('label');
                            label.className = 'tabulator-actions-toggle';
                            const toggleTitle = t(action.labelKey);
                            label.title = toggleTitle;
                            const input = document.createElement('input');
                            input.type = 'checkbox';
                            input.checked = Boolean(action.checked);
                            input.title = toggleTitle;
                            input.setAttribute('aria-label', toggleTitle);
                            input.addEventListener('click', (event) => {
                                event.stopPropagation();
                            });
                            input.addEventListener('change', () => {
                                void (async () => {
                                    const next = input.checked;
                                    const previous = !next;

                                    const runToggle = async (): Promise<void> => {
                                        input.disabled = true;

                                        try {
                                            const patch = await action.onToggle?.(rowData, next);
                                            if (patch && typeof patch === 'object') {
                                                await patchRowAndReformat(cell.getRow(), patch);
                                            }
                                        } catch {
                                            input.checked = previous;
                                        } finally {
                                            input.disabled = false;
                                        }
                                    };

                                    // Confirm solo al desactivar (next=false); activar es directo.
                                    if (action.confirm && !next) {
                                        input.checked = previous;
                                        const titleKey =
                                            typeof action.confirm === 'object'
                                                ? (action.confirm.titleKey ?? 'confirmar_eliminar')
                                                : 'confirmar_eliminar';
                                        const descriptionKey =
                                            typeof action.confirm === 'object'
                                                ? action.confirm.descriptionKey
                                                : undefined;
                                        setPendingDelete({
                                            titleKey,
                                            descriptionKey,
                                            confirmLabelKey: action.labelKey,
                                            destructive: true,
                                            onConfirm: () => {
                                                input.checked = next;
                                                void runToggle();
                                            },
                                        });

                                        return;
                                    }

                                    await runToggle();
                                })();
                            });
                            label.appendChild(input);
                            wrap.appendChild(label);

                            continue;
                        }

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.title = t(action.labelKey);
                        btn.setAttribute('aria-label', t(action.labelKey));
                        btn.className = cn(
                            'tabulator-actions-btn',
                            action.variant === 'danger' && 'tabulator-actions-btn-danger',
                        );
                        btn.innerHTML = actionIconHtml(action);
                        btn.addEventListener('click', (event) => {
                            event.stopPropagation();

                            const ctx: RowActionContext<T> = {
                                updateRow: async (patch) => {
                                    await patchRowAndReformat(cell.getRow(), patch);
                                },
                                updateMatchingRows: async (match, patch) => {
                                    for (const other of cell.getTable().getRows('active')) {
                                        const data = other.getData() as T;
                                        if (match(data)) {
                                            await patchRowAndReformat(other, patch);
                                        }
                                    }
                                },
                                removeRow: async () => {
                                    await cell.getRow().delete();
                                    lastTotalRef.current = Math.max(0, lastTotalRef.current - 1);
                                    syncFooterTotal(
                                        ref.current,
                                        t('total_registros', { count: lastTotalRef.current }),
                                    );
                                },
                            };

                            const runClick = (): void => {
                                btn.disabled = true;
                                void Promise.resolve(action.onClick?.(rowData, ctx)).finally(() => {
                                    btn.disabled = false;
                                });
                            };

                            if (action.confirm) {
                                const titleKey =
                                    typeof action.confirm === 'object'
                                        ? (action.confirm.titleKey ?? 'confirmar_eliminar')
                                        : 'confirmar_eliminar';
                                const descriptionKey =
                                    typeof action.confirm === 'object'
                                        ? action.confirm.descriptionKey
                                        : undefined;
                                setPendingDelete({
                                    titleKey,
                                    descriptionKey,
                                    confirmLabelKey: 'eliminar',
                                    destructive: action.variant === 'danger',
                                    onConfirm: runClick,
                                });

                                return;
                            }

                            runClick();
                        });
                        wrap.appendChild(btn);
                    }

                    return wrap;
                },
            });
        }

        return cols;
    }, [
        dataColumns,
        hiddenColumns,
        rowActions,
        nestedRowsEnabled,
        nestedExpandLabelKey,
        massActionsEnabled,
        actionsColumnSlots,
        clearSelection,
        selectAllMatchingQuery,
        setSelection,
        t,
        i18n.language,
    ]);

    useEffect(() => {
        advancedFiltersRef.current = advancedFilters;
        advancedFilterModeRef.current = advancedFilterMode;
    }, [advancedFilters, advancedFilterMode]);

    useEffect(() => {
        nestedRowsRef.current = nestedRows;
        toggleNestedRef.current = toggleNested;
        formatNestedRowRef.current = formatNestedRow;
        closeNestedRef.current = closeNested;
    }, [closeNested, formatNestedRow, nestedRows, toggleNested]);

    useEffect(() => {
        if (!ref.current) {
            return;
        }

        const langs = buildTabulatorLang(t);
        lastTotalRef.current = 0;

        const table = new Tabulator(ref.current, {
            layout: 'fitColumns',
            pagination: true,
            paginationMode: 'remote',
            paginationSize: pageSize,
            filterMode: 'remote',
            sortMode: 'remote',
            ajaxURL: endpoint,
            ajaxConfig: 'GET',
            columns: tabulatorColumns,
            langs,
            locale: true,
            rowFormatter: nestedRowsRef.current
                ? (row: RowComponent) => {
                      formatNestedRowRef.current(row);
                  }
                : undefined,
            ajaxURLGenerator: (_url, _config, params) => {
                const sort = Array.isArray(params.sort)
                    ? params.sort.map((s: { field: string; dir: string }) => ({
                          field: s.field,
                          dir: s.dir,
                      }))
                    : [];

                sortRef.current = sort;

                const rawFilters = Array.isArray(params.filter) ? params.filter : [];
                headerFiltersRef.current = rawFilters.flatMap(
                    (filter: { field: string; value: unknown }) => {
                        const col = dataColumns.find((c) => c.field === filter.field);
                        const kind = col?.headerFilterKind;

                        if (kind === 'date') {
                            if (!isActiveDateRangeValue(filter.value)) {
                                return [];
                            }

                            return [
                                {
                                    field: filter.field,
                                    type: 'date_between',
                                    value: {
                                        from: filter.value.from || null,
                                        to: filter.value.to || null,
                                    },
                                },
                            ];
                        }

                        if (
                            filter.value === '' ||
                            filter.value === null ||
                            filter.value === undefined
                        ) {
                            return [];
                        }

                        return [
                            {
                                field: filter.field,
                                type: filterTypeForKind(kind),
                                value: filter.value,
                            },
                        ];
                    },
                );

                return requestUrl(
                    {
                        page: params.page ?? 1,
                        size: params.size ?? pageSize,
                        sort,
                    },
                    syncRequestFilters(),
                );
            },
            ajaxResponse: (_url, _params, response) => {
                lastTotalRef.current =
                    typeof response?.total === 'number' && Number.isFinite(response.total)
                        ? response.total
                        : 0;

                queueMicrotask(() => {
                    syncFooterTotal(ref.current, t('total_registros', { count: lastTotalRef.current }));
                });

                return {
                    data: response.data,
                    last_page: response.last_page,
                };
            },
        });

        tableRef.current = table;

        // Reinyecta si Tabulator recrea el footer tras paginar/filtrar.
        table.on('dataProcessed', () => {
            syncFooterTotal(ref.current, t('total_registros', { count: lastTotalRef.current }));

            if (nestedRowsRef.current) {
                if (reloadInPlaceRef.current) {
                    reloadInPlaceRef.current = false;
                    const expanded = expandedIdRef.current;
                    if (expanded) {
                        const stillOnPage = table
                            .getRows('active')
                            .some((row) => rowIdOf(row.getData() as object) === expanded);
                        if (!stillOnPage) {
                            closeNestedRef.current(true);
                        }
                    }
                } else {
                    closeNestedRef.current(true);
                }
            }

            if (selectingAllRef.current) {
                return;
            }

            const filtersKey = JSON.stringify(syncRequestFilters());
            if (
                selectionFiltersKeyRef.current !== '' &&
                selectionFiltersKeyRef.current !== filtersKey
            ) {
                clearSelection();
                selectionFiltersKeyRef.current = filtersKey;

                return;
            }

            selectionFiltersKeyRef.current = filtersKey;
            syncPageCheckboxes();
            syncHeaderSelectState();
        });

        return () => {
            destroyNestedTable();
            table.destroy();
            tableRef.current = null;
        };
        // Recreate on structural changes; pageSize handled via setPageSize below.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [
        endpoint,
        tabulatorColumns,
        requestUrl,
        syncRequestFilters,
        syncPageCheckboxes,
        syncHeaderSelectState,
        t,
        i18n.language,
        dataColumns,
        clearSelection,
        destroyNestedTable,
    ]);

    useEffect(() => {
        tableRef.current?.setPageSize(pageSize);
    }, [pageSize]);

    useEffect(() => {
        if (skipAdvancedReload.current) {
            skipAdvancedReload.current = false;

            return;
        }

        void tableRef.current?.setData();
    }, [advancedFilters, advancedFilterMode]);

    useEffect(() => {
        if (skipReloadNonce.current) {
            skipReloadNonce.current = false;

            return;
        }

        reloadInPlaceRef.current = true;
        void tableRef.current?.setData();
    }, [reloadNonce]);

    useEffect(() => {
        if (skipNestedReloadNonce.current) {
            skipNestedReloadNonce.current = false;

            return;
        }

        reloadNestedIfOpen();
    }, [nestedRows?.reloadNonce, reloadNestedIfOpen]);

    useEffect(() => {
        const table = tableRef.current;

        if (!table) {
            return;
        }

        for (const col of dataColumns) {
            const field = col.field as string;

            if (hiddenColumns.includes(field)) {
                table.hideColumn(field);
            } else {
                table.showColumn(field);
            }
        }
    }, [hiddenColumns, dataColumns]);

    const toggleColumn = (field: string, visible: boolean) => {
        const next = visible ? hiddenColumns.filter((f) => f !== field) : [...hiddenColumns, field];
        setHiddenColumns(next);
        persist(next, pageSize);
    };

    const changePageSize = (size: number) => {
        setPageSize(size);
        persist(hiddenColumns, size);
    };

    const runMassAction = (action: MassAction<T>): void => {
        setMassOpen(false);
        const pageById = new Map<string, T>();
        for (const row of tableRef.current?.getRows('active') ?? []) {
            const data = row.getData() as T;
            const id = rowIdOf(data);
            if (id) {
                pageById.set(id, data);
            }
        }

        // Toda la selección (consulta filtrada), no solo filas de la página visible.
        const rows = [...selectedIdsRef.current].map((id) => {
            const onPage = pageById.get(id);
            if (onPage) {
                return onPage;
            }

            const numeric = Number(id);

            return {
                id: Number.isFinite(numeric) && String(numeric) === id ? numeric : id,
            } as T;
        });

        if (rows.length === 0) {
            return;
        }

        const execute = () => {
            void Promise.resolve(action.onAction(rows)).then(() => {
                clearSelection();
            });
        };

        if (action.confirm) {
            const titleKey =
                typeof action.confirm === 'object'
                    ? (action.confirm.titleKey ?? 'confirmar_eliminar')
                    : 'confirmar_eliminar';
            const descriptionKey =
                typeof action.confirm === 'object'
                    ? action.confirm.descriptionKey
                    : undefined;
            setPendingDelete({
                titleKey,
                descriptionKey,
                confirmLabelKey: action.variant === 'danger' ? 'eliminar' : action.labelKey,
                destructive: action.variant === 'danger',
                onConfirm: execute,
            });

            return;
        }

        execute();
    };

    const orderedMassActions = useMemo(() => {
        if (!massActionsEnabled || !massActions) {
            return [];
        }

        return [
            ...massActions.filter((action) => action.variant !== 'danger'),
            ...massActions.filter((action) => action.variant === 'danger'),
        ];
    }, [massActions, massActionsEnabled]);

    const activeAdvancedFilters = useMemo(
        () => (advancedFilters ?? []).filter(isActiveTableFilter),
        [advancedFilters],
    );

    const showAdvancedChips =
        Boolean(advancedFilterChips) &&
        Boolean(onAdvancedFiltersChange) &&
        activeAdvancedFilters.length > 0;

    const dismissAdvancedField = (field: string) => {
        if (!onAdvancedFiltersChange || !advancedFilters) {
            return;
        }

        const next = advancedFilters.filter((filter) => filter.field !== field);
        const active = next.filter(isActiveTableFilter);
        onAdvancedFiltersChange(active.length === 0 ? undefined : next);
    };

    const formatChipValue = (filter: TableFilter): string => {
        const meta = advancedFilterChips?.[filter.field];
        if (meta?.formatValue) {
            return meta.formatValue(filter.value);
        }

        if (Array.isArray(filter.value)) {
            return filter.value.map(String).join(', ');
        }

        return String(filter.value ?? '');
    };

    return (
        <div className={cn('space-y-3', className)}>
            <div className="flex flex-wrap items-center gap-2">
                {massActionsEnabled ? (
                    <div className="relative">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled={selectedCount === 0}
                            aria-haspopup="menu"
                            aria-expanded={massOpen}
                            onClick={() => {
                                setColumnsOpen(false);
                                setMassOpen((open) => !open);
                            }}
                        >
                            {t('acciones_masivas')}
                        </Button>
                        {massOpen && selectedCount > 0 ? (
                            <div
                                role="menu"
                                className="absolute z-20 mt-1 min-w-48 rounded-md border border-slate-200 bg-white p-1 shadow-md"
                            >
                                {orderedMassActions.map((action) => (
                                    <button
                                        key={action.id}
                                        type="button"
                                        role="menuitem"
                                        className={cn(
                                            'block w-full rounded px-2 py-1.5 text-left text-sm hover:bg-slate-50',
                                            action.variant === 'danger'
                                                ? 'text-red-700'
                                                : 'text-slate-700',
                                        )}
                                        onClick={() => runMassAction(action)}
                                    >
                                        {t(action.labelKey)}
                                    </button>
                                ))}
                            </div>
                        ) : null}
                    </div>
                ) : null}

                {onOpenAdvancedSearch ? (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            setMassOpen(false);
                            setColumnsOpen(false);
                            onOpenAdvancedSearch();
                        }}
                    >
                        <span className="inline-flex items-center gap-1.5">
                            {t('filtros_avanzados')}
                            {showAdvancedChips ? (
                                <span className="inline-flex min-w-5 items-center justify-center rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-xs font-medium text-slate-700">
                                    {activeAdvancedFilters.length}
                                </span>
                            ) : null}
                        </span>
                    </Button>
                ) : null}

                <div className="relative">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            setMassOpen(false);
                            setColumnsOpen((open) => !open);
                        }}
                    >
                        {t('mostrar_ocultar_columnas')}
                    </Button>
                    {columnsOpen ? (
                        <div className="absolute z-20 mt-1 min-w-48 rounded-md border border-slate-200 bg-white p-2 shadow-md">
                            {dataColumns.map((col) => {
                                const field = col.field as string;
                                const checked = !hiddenColumns.includes(field);

                                return (
                                    <label
                                        key={field}
                                        className="flex cursor-pointer items-center gap-2 px-1 py-1 text-sm text-slate-700"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={(event) =>
                                                toggleColumn(field, event.target.checked)
                                            }
                                        />
                                        {String(col.title ?? field)}
                                    </label>
                                );
                            })}
                        </div>
                    ) : null}
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-600">
                    <span>{t('mostrar_registros')}</span>
                    <select
                        className="h-8 rounded-md border border-slate-200 bg-white px-2 text-sm"
                        value={pageSize}
                        onChange={(event) => changePageSize(Number(event.target.value))}
                    >
                        {PAGE_SIZE_OPTIONS.map((size) => (
                            <option key={size} value={size}>
                                {size}
                            </option>
                        ))}
                    </select>
                </label>

                {exportable ? (
                    <>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => exportDownload('xlsx')}
                        >
                            {t('exportar_excel')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => exportDownload('pdf')}
                        >
                            {t('exportar_pdf')}
                        </Button>
                    </>
                ) : null}

                {toolbarExtra}
            </div>

            {showAdvancedChips ? (
                <div
                    className="flex flex-wrap items-center gap-2 text-sm text-slate-600"
                    aria-label={t('filtrado_por')}
                >
                    <span className="font-medium text-slate-700">{t('filtrado_por')}</span>
                    {activeAdvancedFilters.map((filter) => {
                        const label =
                            advancedFilterChips?.[filter.field]?.label ?? filter.field;

                        return (
                            <span
                                key={filter.field}
                                className="inline-flex max-w-full items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-slate-800"
                            >
                                <span className="truncate">
                                    {label}: {formatChipValue(filter)}
                                </span>
                                <button
                                    type="button"
                                    className="shrink-0 rounded p-0.5 text-slate-500 hover:bg-slate-200 hover:text-slate-800"
                                    aria-label={`${t('limpiar')} ${label}`}
                                    onClick={() => dismissAdvancedField(filter.field)}
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            </span>
                        );
                    })}
                </div>
            ) : null}

            <div ref={ref} className="tabulator-erp" />

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingDelete(null);
                    }
                }}
                title={t(pendingDelete?.titleKey ?? 'confirmar_eliminar')}
                description={
                    pendingDelete?.descriptionKey
                        ? t(pendingDelete.descriptionKey)
                        : undefined
                }
                confirmLabel={t(pendingDelete?.confirmLabelKey ?? 'eliminar')}
                destructive={pendingDelete?.destructive ?? true}
                onConfirm={() => {
                    pendingDelete?.onConfirm();
                    setPendingDelete(null);
                }}
            />
        </div>
    );
}
