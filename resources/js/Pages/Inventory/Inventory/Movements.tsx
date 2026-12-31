import { router } from '@inertiajs/react';
import { Warehouse } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormHelpScope, Input } from '@/Components/Form';
import AppLayout from '@/Layouts/AppLayout';
import '../../../../css/tabulator-erp.css';
import { formatDecimal } from '@/lib/format';
import { getJson } from '@/lib/http';
import type {
    InventoryDeskStore,
    InventoryMovementOption,
    InventoryProductOption,
    InventoryRecentMovement,
} from '@/types/inventory';

import InventoryMovementForm from './components/InventoryMovementForm';

type DeskContext = {
    store_id: number | null;
    movement_id: number | null;
    bin_id: number | null;
    lot_id: number | null;
};

type Props = {
    product: InventoryProductOption | null;
    movements: InventoryMovementOption[];
    recent: InventoryRecentMovement[];
    context: DeskContext;
    stores: InventoryDeskStore[];
    can?: { create_lot?: boolean };
};

export default function Movements({ product, movements, recent, context, stores, can }: Props) {
    const { t, i18n } = useTranslation();
    const [query, setQuery] = useState('');
    const [debouncedQuery, setDebouncedQuery] = useState('');
    const [fetched, setFetched] = useState<{
        query: string;
        rows: InventoryProductOption[];
    }>({ query: '', rows: [] });
    const [resultsDismissed, setResultsDismissed] = useState(false);
    const productKey = product?.id ?? null;
    const [picked, setPicked] = useState<{
        productId: number | null;
        storeId: number | null;
    }>({ productId: productKey, storeId: context.store_id });

    useEffect(() => {
        const timer = window.setTimeout(() => setDebouncedQuery(query.trim()), 250);

        return () => window.clearTimeout(timer);
    }, [query]);

    useEffect(() => {
        if (debouncedQuery === '') {
            return;
        }

        const controller = new AbortController();
        void getJson<{ data: InventoryProductOption[] }>(
            `/admin/stocks/inventory/products/search?q=${encodeURIComponent(debouncedQuery)}`,
            { signal: controller.signal },
        )
            .then((payload) => setFetched({ query: debouncedQuery, rows: payload.data }))
            .catch(() => {
                if (!controller.signal.aborted) {
                    setFetched({ query: debouncedQuery, rows: [] });
                }
            });

        return () => controller.abort();
    }, [debouncedQuery]);

    const searchReady = debouncedQuery !== '' && fetched.query === debouncedQuery;
    const showResults = searchReady && !resultsDismissed;
    const results = searchReady ? fetched.rows : [];
    const selectedStoreId = picked.productId === productKey ? picked.storeId : context.store_id;
    const selectedStore = stores.find((store) => store.id === selectedStoreId) ?? null;
    const selectStoreLabel = t('inventario_seleccionar_almacen');

    useEffect(() => {
        if (!showResults) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setResultsDismissed(true);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [showResults]);

    const chooseProduct = (id: number) => {
        setResultsDismissed(true);
        router.get(
            '/admin/stocks/inventory/movements',
            { product: id },
            { preserveState: false, preserveScroll: true },
        );
    };

    const chooseStore = (storeId: number) => {
        setPicked({
            productId: productKey,
            storeId,
        });
    };

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'inventario',
                suboptionKey: 'inventario_puesto',
                optionHref: '/admin/stocks/inventory',
            }}
            backHref="/admin/stocks/inventory"
        >
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-1">
                    <FormHelpScope value="inventory">
                        <Field
                            label={t('inventario_buscar_articulo')}
                            htmlFor="inventory-product-search"
                            fieldKey="product_search"
                        >
                            <div className="relative">
                                <Input
                                    id="inventory-product-search"
                                    type="search"
                                    value={query}
                                    onChange={(event) => {
                                        setQuery(event.target.value);
                                        setResultsDismissed(false);
                                    }}
                                    placeholder={t('buscar')}
                                    autoComplete="off"
                                />
                                {showResults ? (
                                    <ul className="absolute top-full z-20 mt-1 max-h-64 w-full overflow-y-auto divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-lg">
                                        {results.length === 0 ? (
                                            <li className="px-4 py-3 text-sm text-slate-500">
                                                {t('inventario_sin_resultados')}
                                            </li>
                                        ) : (
                                            results.map((item) => (
                                                <li key={item.id}>
                                                    <button
                                                        type="button"
                                                        className="flex w-full items-center justify-between px-4 py-3 text-left text-sm hover:bg-slate-50"
                                                        onClick={() => chooseProduct(item.id)}
                                                    >
                                                        <span>{item.name}</span>
                                                        <span className="text-slate-500">
                                                            {item.ref ?? item.manual_ref ?? ''}
                                                        </span>
                                                    </button>
                                                </li>
                                            ))
                                        )}
                                    </ul>
                                ) : null}
                            </div>
                        </Field>
                    </FormHelpScope>

                    <section className="rounded-xl border border-slate-200 bg-white p-4">
                        <h2 className="mb-3 text-sm font-semibold text-slate-900">
                            {t('inventario_ultimos_movimientos')}
                        </h2>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead>
                                    <tr className="border-b border-slate-200 text-left">
                                        <th className="px-3 py-2 font-medium">{t('producto')}</th>
                                        <th className="px-3 py-2 font-medium">
                                            {t('tipo_movimiento')}
                                        </th>
                                        <th className="px-3 py-2 text-center font-medium">
                                            {t('cantidad')}
                                        </th>
                                        <th className="px-3 py-2 font-medium">{t('almacen')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {recent.map((row) => (
                                        <tr key={row.id} className="border-b border-slate-100">
                                            <td className="px-3 py-2">{row.product_name}</td>
                                            <td className="px-3 py-2">{row.movement_name}</td>
                                            <td className="px-3 py-2 text-right font-mono">
                                                {formatDecimal(row.quantity, 3, i18n.language)}
                                            </td>
                                            <td className="px-3 py-2">{row.store_name}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div className="space-y-6 lg:col-span-2">
                    {product ? (
                        <section className="rounded-xl border border-slate-200 bg-white p-4">
                            <h2 className="mb-3 text-sm font-semibold text-slate-900">
                                {product.name}
                            </h2>
                            <p className="mb-3 text-sm text-slate-600">
                                {t('unidad')}: {product.unit_name ?? ''}
                            </p>
                            <h3 className="mb-2 text-sm font-medium text-slate-800">
                                {t('inventario_almacenes_articulo')}
                            </h3>
                            <div className="max-h-[min(18rem,40vh)] overflow-y-auto">
                                <table className="min-w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-slate-200 text-left">
                                            <th className="px-3 py-2 font-medium">
                                                {t('almacen')}
                                            </th>
                                            <th className="px-3 py-2 text-center font-medium">
                                                {t('cantidad')}
                                            </th>
                                            <th className="px-3 py-2 text-center font-medium">
                                                {t('acciones')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {stores.map((store) => {
                                            const quantity = Number.parseFloat(store.quantity);
                                            const nonPositive = Number.isFinite(quantity)
                                                ? quantity <= 0
                                                : false;

                                            return (
                                                <tr
                                                    key={store.id}
                                                    className={`cursor-pointer border-b border-slate-100 ${
                                                        selectedStoreId === store.id
                                                            ? 'bg-slate-100'
                                                            : ''
                                                    }`}
                                                    onClick={() => chooseStore(store.id)}
                                                >
                                                    <td className="px-3 py-2">{store.name}</td>
                                                    <td
                                                        className={`px-3 py-2 text-right font-mono ${
                                                            nonPositive ? 'bg-amber-100' : ''
                                                        }`}
                                                    >
                                                        {formatDecimal(
                                                            store.quantity,
                                                            3,
                                                            i18n.language,
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        <div className="tabulator-actions-wrap">
                                                            <button
                                                                type="button"
                                                                className="tabulator-actions-btn"
                                                                title={selectStoreLabel}
                                                                aria-label={selectStoreLabel}
                                                                onClick={(event) => {
                                                                    event.stopPropagation();
                                                                    chooseStore(store.id);
                                                                }}
                                                            >
                                                                <Warehouse
                                                                    size={14}
                                                                    strokeWidth={2}
                                                                    aria-hidden
                                                                />
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    ) : (
                        <p className="text-sm text-slate-500">{t('inventario_sin_articulo')}</p>
                    )}

                    {product && !selectedStore ? (
                        <p className="text-sm text-slate-600">
                            {t('inventario_selecciona_almacen')}
                        </p>
                    ) : null}

                    {product && selectedStore ? (
                        <InventoryMovementForm
                            key={`${product.id}-${selectedStore.id}-${context.movement_id ?? ''}-${context.bin_id ?? ''}-${context.lot_id ?? ''}-${recent[0]?.id ?? 0}`}
                            product={product}
                            movements={movements}
                            stores={stores}
                            selectedStore={selectedStore}
                            initialMovementId={context.movement_id}
                            initialBinId={context.bin_id}
                            initialLotId={context.lot_id}
                            canCreateLot={can?.create_lot ?? false}
                            submitUrl="/admin/stocks/inventory"
                        />
                    ) : null}
                </div>
            </div>
        </AppLayout>
    );
}
