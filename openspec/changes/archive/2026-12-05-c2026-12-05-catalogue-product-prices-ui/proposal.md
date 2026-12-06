# Proposal

## Why

El tab Precios (Capa 0) funciona, pero la maquetación no sigue el chrome
de Unidades/General, los importes ocupan media página sin moneda, y el
histórico no recuerda en qué divisa se grabó. Hay que alinear UI al
design system y anclar precios a la moneda default de la company.

## What Changes

- Chrome del panel Precios = tarjeta ficha (borde, padding, título,
  ayuda) como Unidades.
- Input group con addon derecho (símbolo/código moneda); sin default →
  addon vacío + aviso setear moneda (sin bloquear guardado).
- `product_prices.currency_id` nullable; al grabar versión = default
  company o null.
- Importes compactos + texto numérico a la derecha (`NumberInput` /
  form-layout-polish).
- Histórico muestra símbolo de la moneda de esa versión.
- Specs `catalogue-product-prices`; Pest; docs Catalog breve.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `catalogue-product-prices`: moneda en versiones + UI chrome / input
  group / layout compacto.

## Impact

- Migración `currency_id`; `RecordProductPrice` + InertiaData; Form kit
  (InputGroup y/o `NumberInput` `text-right`); `ProductPricesPanel`.
- Sin tocar Company currencies CRUD ni modos de tarifa.
- E2E §4: N/A. R-TEN-05 en precios ya cubierto; FK currency global.

## Excepciones a standards

Ninguna.
