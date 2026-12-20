import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';

import RecordEditLayout from '@/Components/Records/RecordEditLayout';
import RecordSummary from '@/Components/Records/RecordSummary';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/format';
import { auditRecordSummaryFields } from '@/lib/recordSummary';
import type {
    ClassificationOption,
    ProductDocItem,
    ProductImageItem,
    ProductPremiumMasterRow,
    ProductPriceCurrency,
    ProductPriceItem,
    ProductRow,
} from '@/types/catalog';

import ProductDocsPanel from './components/ProductDocsPanel';
import ProductForm from './components/ProductForm';
import ProductImagesPanel from './components/ProductImagesPanel';
import ProductPricesPanel from './components/ProductPricesPanel';
import ProductUnitsPanel, {
    type ProductUnitOption,
    type ResolvedSaleUnit,
} from './components/ProductUnitsPanel';

type Props = {
    product: ProductRow;
    images: ProductImageItem[];
    docs: ProductDocItem[];
    units: ProductUnitOption[];
    unit_options: ProductUnitOption[];
    default_unit_id: number | null;
    base_unit_id: number | null;
    moq: string;
    sale_increment: string;
    resolved_sale_unit: ResolvedSaleUnit | null;
    global_default_unit: ResolvedSaleUnit | null;
    current_price: ProductPriceItem | null;
    price_history: ProductPriceItem[];
    premium_tariffs?: ProductPremiumMasterRow[];
    premium_profit_margins?: ProductPremiumMasterRow[];
    default_currency: ProductPriceCurrency | null;
    family_options: ClassificationOption[];
    category_options: ClassificationOption[];
    tag_options: ClassificationOption[];
    pattern_options: ClassificationOption[];
    can: {
        manage_images: boolean;
        manage_docs: boolean;
        manage_units: boolean;
        manage_prices: boolean;
        manage_premium: boolean;
        create_tags: boolean;
    };
    image_limits: {
        max_files: number;
        max_kilobytes: number;
    };
    doc_limits: {
        max_files: number;
        max_kilobytes: number;
    };
};

export default function Edit({
    product,
    images,
    docs,
    units = [],
    unit_options = [],
    default_unit_id = null,
    base_unit_id = null,
    moq = '1.00',
    sale_increment = '1.00',
    resolved_sale_unit = null,
    global_default_unit = null,
    current_price = null,
    price_history = [],
    premium_tariffs = [],
    premium_profit_margins = [],
    default_currency = null,
    family_options,
    category_options,
    tag_options,
    pattern_options = [],
    can,
    image_limits,
    doc_limits,
}: Props) {
    const { t, i18n } = useTranslation();

    const typeLabel = product.type === 'service' ? t('servicio') : t('producto_fisico');

    const summaryFields = useMemo(
        () => [
            { labelKey: 'tipo', value: typeLabel },
            ...auditRecordSummaryFields({
                created_at: formatDate(product.created_at ?? null, i18n.language) || undefined,
                updated_at: formatDate(product.updated_at ?? null, i18n.language) || undefined,
            }),
        ],
        [product.created_at, product.updated_at, i18n.language, typeLabel],
    );

    return (
        <AppLayout
            breadcrumb={{
                optionKey: 'catalogo',
                suboptionKey: 'editar',
                optionHref: '/admin/products',
            }}
            backHref="/admin/products"
            actions={[]}
        >
            <RecordEditLayout
                summary={
                    <RecordSummary
                        titleKey="edicion_producto"
                        titleParams={{ name: product.name }}
                        fields={summaryFields}
                    />
                }
                tabs={[
                    {
                        id: 'general',
                        labelKey: 'general',
                        panel: (
                            <ProductForm
                                mode="edit"
                                method="put"
                                submitUrl={`/admin/products/${product.id}`}
                                initial={product}
                                familyOptions={family_options}
                                categoryOptions={category_options}
                                tagOptions={tag_options}
                                patternOptions={pattern_options}
                                canCreateTags={can.create_tags}
                            />
                        ),
                    },
                    {
                        id: 'images',
                        labelKey: 'imagenes',
                        panel: (
                            <ProductImagesPanel
                                productId={product.id}
                                images={images}
                                canManage={can.manage_images}
                                maxFiles={image_limits.max_files}
                                maxSizeBytes={image_limits.max_kilobytes * 1024}
                            />
                        ),
                    },
                    {
                        id: 'docs',
                        labelKey: 'documentos',
                        panel: (
                            <ProductDocsPanel
                                productId={product.id}
                                docs={docs}
                                canManage={can.manage_docs}
                                maxFiles={doc_limits.max_files}
                                maxSizeBytes={doc_limits.max_kilobytes * 1024}
                            />
                        ),
                    },
                    {
                        id: 'unidades',
                        labelKey: 'unidades',
                        panel: (
                            <ProductUnitsPanel
                                submitUrl={`/admin/products/${product.id}/units`}
                                units={units}
                                unitOptions={unit_options}
                                defaultUnitId={default_unit_id}
                                baseUnitId={base_unit_id}
                                moq={moq}
                                saleIncrement={sale_increment}
                                resolvedSaleUnit={resolved_sale_unit}
                                globalDefaultUnit={global_default_unit}
                                canUpdate={can.manage_units}
                            />
                        ),
                    },
                    {
                        id: 'precios',
                        labelKey: 'precios',
                        panel: (
                            <ProductPricesPanel
                                submitUrl={`/admin/products/${product.id}/prices`}
                                premiumSubmitUrl={`/admin/products/${product.id}/premium-rates`}
                                currentPrice={current_price}
                                priceHistory={price_history}
                                premiumTariffs={premium_tariffs}
                                premiumProfitMargins={premium_profit_margins}
                                defaultCurrency={default_currency}
                                canUpdate={can.manage_prices}
                                canManagePremium={can.manage_premium}
                            />
                        ),
                    },
                ]}
            />
        </AppLayout>
    );
}
