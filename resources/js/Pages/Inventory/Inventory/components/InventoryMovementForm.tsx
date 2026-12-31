import { useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FormActions, FormHelpScope, Input, NumberInput, Select } from '@/Components/Form';
import { Button } from '@/Components/ui/button';
import { getJson } from '@/lib/http';
import type {
    InventoryBinOption,
    InventoryDeskStore,
    InventoryLotOption,
    InventoryMovementOption,
    InventoryProductOption,
} from '@/types/inventory';

type InventoryMovementFormData = {
    product_id: string;
    stock_movement_id: string;
    qty: string;
    store_id: string;
    store_bin_id: string;
    origin_store_id: string;
    destination_store_id: string;
    origin_store_bin_id: string;
    destination_store_bin_id: string;
    lot_id: string;
    new_lot_code: string;
    lot_mode: 'existing' | 'new';
};

type Props = {
    product: InventoryProductOption;
    movements: InventoryMovementOption[];
    stores: InventoryDeskStore[];
    selectedStore: InventoryDeskStore;
    initialMovementId: number | null;
    initialBinId: number | null;
    initialLotId: number | null;
    canCreateLot: boolean;
    submitUrl: string;
};

export default function InventoryMovementForm({
    product,
    movements,
    stores,
    selectedStore,
    initialMovementId,
    initialBinId,
    initialLotId,
    canCreateLot,
    submitUrl,
}: Props) {
    const { t } = useTranslation();
    const [lots, setLots] = useState<InventoryLotOption[]>([]);
    const [originBins, setOriginBins] = useState<{ storeId: number; rows: InventoryBinOption[] }>({
        storeId: 0,
        rows: [],
    });
    const [destinationBins, setDestinationBins] = useState<{
        storeId: number;
        rows: InventoryBinOption[];
    }>({ storeId: 0, rows: [] });
    const [storeBins, setStoreBins] = useState<{ storeId: number; rows: InventoryBinOption[] }>({
        storeId: 0,
        rows: [],
    });

    const form = useForm<InventoryMovementFormData>({
        product_id: String(product.id),
        stock_movement_id: initialMovementId ? String(initialMovementId) : '',
        qty: '',
        store_id: String(selectedStore.id),
        store_bin_id: initialBinId ? String(initialBinId) : '',
        origin_store_id: String(selectedStore.id),
        destination_store_id: '',
        origin_store_bin_id: initialBinId ? String(initialBinId) : '',
        destination_store_bin_id: '',
        lot_id: initialLotId ? String(initialLotId) : '',
        new_lot_code: '',
        lot_mode: 'existing',
    });

    const selectedMovement = movements.find(
        (movement) => String(movement.id) === form.data.stock_movement_id,
    );
    const isTransfer = selectedMovement?.sign === 'x';
    const isInbound = selectedMovement?.sign === 's' || selectedMovement?.sign === 'y';
    const batchManagement = product.batch_management === true;
    const destinationStore = stores.find(
        (store) => String(store.id) === form.data.destination_store_id,
    );

    const movementOptions = useMemo(
        () =>
            movements.map((movement) => ({
                value: String(movement.id),
                label: `${movement.acronym} · ${movement.name}`,
            })),
        [movements],
    );
    const destinationOptions = useMemo(
        () =>
            stores
                .filter((store) => store.id !== selectedStore.id)
                .map((store) => ({ value: String(store.id), label: store.name })),
        [selectedStore.id, stores],
    );

    useEffect(() => {
        if (!batchManagement) {
            return;
        }

        const controller = new AbortController();
        void getJson<{ data: InventoryLotOption[] }>(
            `/admin/stocks/inventory/products/${product.id}/lots`,
            { signal: controller.signal },
        )
            .then((payload) => setLots(payload.data))
            .catch(() => setLots([]));

        return () => controller.abort();
    }, [batchManagement, product.id]);

    useEffect(() => {
        if (isTransfer || !selectedStore.has_map) {
            return;
        }

        const storeId = selectedStore.id;
        const controller = new AbortController();
        void getJson<{ data: InventoryBinOption[] }>(
            `/admin/stocks/inventory/stores/${storeId}/bins`,
            { signal: controller.signal },
        )
            .then((payload) => setStoreBins({ storeId, rows: payload.data }))
            .catch(() => setStoreBins({ storeId, rows: [] }));

        return () => controller.abort();
    }, [isTransfer, selectedStore.has_map, selectedStore.id]);

    useEffect(() => {
        if (!isTransfer || !selectedStore.has_map) {
            return;
        }

        const storeId = selectedStore.id;
        const controller = new AbortController();
        void getJson<{ data: InventoryBinOption[] }>(
            `/admin/stocks/inventory/stores/${storeId}/bins`,
            { signal: controller.signal },
        )
            .then((payload) => setOriginBins({ storeId, rows: payload.data }))
            .catch(() => setOriginBins({ storeId, rows: [] }));

        return () => controller.abort();
    }, [isTransfer, selectedStore.has_map, selectedStore.id]);

    useEffect(() => {
        if (!isTransfer || !destinationStore?.has_map) {
            return;
        }

        const storeId = destinationStore.id;
        const controller = new AbortController();
        void getJson<{ data: InventoryBinOption[] }>(
            `/admin/stocks/inventory/stores/${storeId}/bins`,
            { signal: controller.signal },
        )
            .then((payload) => setDestinationBins({ storeId, rows: payload.data }))
            .catch(() => setDestinationBins({ storeId, rows: [] }));

        return () => controller.abort();
    }, [isTransfer, destinationStore?.has_map, destinationStore?.id]);

    const visibleStoreBins =
        !isTransfer && selectedStore.has_map && storeBins.storeId === selectedStore.id
            ? storeBins.rows
            : [];
    const visibleOriginBins =
        isTransfer && selectedStore.has_map && originBins.storeId === selectedStore.id
            ? originBins.rows
            : [];
    const visibleDestinationBins =
        isTransfer && destinationStore?.has_map && destinationBins.storeId === destinationStore.id
            ? destinationBins.rows
            : [];

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => {
            const lotPayload = batchManagement
                ? isInbound && data.lot_mode === 'new'
                    ? { new_lot_code: data.new_lot_code, lot_id: null }
                    : { lot_id: data.lot_id || null, new_lot_code: null }
                : {};

            if (isTransfer) {
                return {
                    product_id: data.product_id,
                    stock_movement_id: data.stock_movement_id,
                    qty: data.qty,
                    origin_store_id: String(selectedStore.id),
                    destination_store_id: data.destination_store_id,
                    origin_store_bin_id: selectedStore.has_map ? data.origin_store_bin_id : null,
                    destination_store_bin_id: destinationStore?.has_map
                        ? data.destination_store_bin_id
                        : null,
                    ...lotPayload,
                };
            }

            return {
                product_id: data.product_id,
                stock_movement_id: data.stock_movement_id,
                qty: data.qty,
                store_id: String(selectedStore.id),
                store_bin_id: selectedStore.has_map ? data.store_bin_id : null,
                ...lotPayload,
            };
        });

        form.post(submitUrl);
    };

    return (
        <FormHelpScope value="inventory">
            <form
                onSubmit={onSubmit}
                className="space-y-4 rounded-xl border border-slate-200 bg-white p-6"
            >
                <h3 className="text-base font-semibold text-slate-900">
                    {t('inventario_movimiento_en')} <b>{selectedStore.name}</b>
                </h3>
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('tipo_movimiento')}
                        htmlFor="inventory-movement"
                        fieldKey="stock_movement_id"
                        error={form.errors.stock_movement_id}
                        required
                    >
                        <Select
                            id="inventory-movement"
                            options={movementOptions}
                            value={form.data.stock_movement_id}
                            onChange={(value) => form.setData('stock_movement_id', value)}
                            placeholder={t('elegir')}
                        />
                    </Field>
                    <Field label={t('almacen')} htmlFor="inventory-store" fieldKey="store_id">
                        <Input id="inventory-store" value={selectedStore.name} readOnly />
                    </Field>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Field
                        label={t('cantidad')}
                        htmlFor="inventory-qty"
                        fieldKey="qty"
                        error={form.errors.qty}
                        required
                    >
                        <NumberInput
                            id="inventory-qty"
                            decimals={3}
                            value={form.data.qty}
                            onChange={(value) => form.setData('qty', value)}
                        />
                    </Field>
                    <Field label={t('unidad')} htmlFor="inventory-unit" fieldKey="unit_name">
                        <Input id="inventory-unit" value={product.unit_name ?? ''} readOnly />
                    </Field>
                </div>

                {!isTransfer ? (
                    selectedStore.has_map ? (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('hueco')}
                                htmlFor="inventory-bin"
                                fieldKey="store_bin_id"
                                error={form.errors.store_bin_id}
                                required
                            >
                                <Select
                                    id="inventory-bin"
                                    options={visibleStoreBins.map((bin) => ({
                                        value: String(bin.id),
                                        label: bin.code,
                                    }))}
                                    value={form.data.store_bin_id}
                                    onChange={(value) => form.setData('store_bin_id', value)}
                                    placeholder={t('elegir')}
                                />
                            </Field>
                        </div>
                    ) : null
                ) : (
                    <>
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('almacen_origen')}
                                htmlFor="inventory-origin-store"
                                fieldKey="origin_store_id"
                            >
                                <Input
                                    id="inventory-origin-store"
                                    value={selectedStore.name}
                                    readOnly
                                />
                            </Field>
                            {selectedStore.has_map ? (
                                <Field
                                    label={t('hueco_origen')}
                                    htmlFor="inventory-origin-bin"
                                    fieldKey="origin_store_bin_id"
                                    error={form.errors.origin_store_bin_id}
                                    required
                                >
                                    <Select
                                        id="inventory-origin-bin"
                                        options={visibleOriginBins.map((bin) => ({
                                            value: String(bin.id),
                                            label: bin.code,
                                        }))}
                                        value={form.data.origin_store_bin_id}
                                        onChange={(value) =>
                                            form.setData('origin_store_bin_id', value)
                                        }
                                        placeholder={t('elegir')}
                                    />
                                </Field>
                            ) : null}
                        </div>
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <Field
                                label={t('almacen_destino')}
                                htmlFor="inventory-destination-store"
                                fieldKey="destination_store_id"
                                error={form.errors.destination_store_id}
                                required
                            >
                                <Select
                                    id="inventory-destination-store"
                                    options={destinationOptions}
                                    value={form.data.destination_store_id}
                                    onChange={(value) => {
                                        form.setData('destination_store_id', value);
                                        form.setData('destination_store_bin_id', '');
                                    }}
                                    placeholder={t('elegir')}
                                />
                            </Field>
                            {destinationStore?.has_map ? (
                                <Field
                                    label={t('hueco_destino')}
                                    htmlFor="inventory-destination-bin"
                                    fieldKey="destination_store_bin_id"
                                    error={form.errors.destination_store_bin_id}
                                    required
                                >
                                    <Select
                                        id="inventory-destination-bin"
                                        options={visibleDestinationBins.map((bin) => ({
                                            value: String(bin.id),
                                            label: bin.code,
                                        }))}
                                        value={form.data.destination_store_bin_id}
                                        onChange={(value) =>
                                            form.setData('destination_store_bin_id', value)
                                        }
                                        placeholder={t('elegir')}
                                    />
                                </Field>
                            ) : null}
                        </div>
                    </>
                )}

                {batchManagement ? (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        {isInbound && canCreateLot ? (
                            <Field
                                label={t('lote')}
                                htmlFor="inventory-lot-mode"
                                fieldKey="lot_mode"
                            >
                                <Select
                                    id="inventory-lot-mode"
                                    options={[
                                        { value: 'existing', label: t('lote_elegir') },
                                        { value: 'new', label: t('lote_crear') },
                                    ]}
                                    value={form.data.lot_mode}
                                    onChange={(value) =>
                                        form.setData(
                                            'lot_mode',
                                            value === 'new' ? 'new' : 'existing',
                                        )
                                    }
                                />
                            </Field>
                        ) : null}
                        {isInbound && canCreateLot && form.data.lot_mode === 'new' ? (
                            <Field
                                label={t('lote_nuevo_codigo')}
                                htmlFor="inventory-new-lot-code"
                                fieldKey="new_lot_code"
                                error={form.errors.new_lot_code}
                                required
                            >
                                <Input
                                    id="inventory-new-lot-code"
                                    value={form.data.new_lot_code}
                                    maxLength={50}
                                    onChange={(event) =>
                                        form.setData('new_lot_code', event.target.value)
                                    }
                                />
                            </Field>
                        ) : (
                            <Field
                                label={t('lote')}
                                htmlFor="inventory-lot"
                                fieldKey="lot_id"
                                error={form.errors.lot_id}
                                required={isInbound}
                            >
                                <Select
                                    id="inventory-lot"
                                    options={lots.map((lot) => ({
                                        value: String(lot.id),
                                        label: lot.code,
                                    }))}
                                    value={form.data.lot_id}
                                    onChange={(value) => form.setData('lot_id', value)}
                                    placeholder={t('elegir')}
                                />
                            </Field>
                        )}
                    </div>
                ) : null}

                <FormActions>
                    <Button type="submit" disabled={form.processing}>
                        {t('guardar')}
                    </Button>
                </FormActions>
            </form>
        </FormHelpScope>
    );
}
