# Tasks

> Capa 0 precios. E2E §4: N/A. R-TEN-05 obligatorio en ProductPrice.
> Sin `pricing_mode` ni tarifas.

## 1. Datos

- [x] 1.1 Migración `product_prices` (company_id, product_id,
      reference_cost decimal 4, base_sale_price decimal 3, status,
      softDeletes) + modelo `ProductPrice` (BelongsToCompany, Auditable,
      casts, enum, factory). Verificar migrate + factory.
- [x] 1.2 Relación `Product::prices()` / currentPrice. Verificar unit/
      Feature.

## 2. Backend

- [x] 2.1 Action `RecordProductPrice` (supersede + create current).
      Verificar Feature: primera versión; segunda supersede; ≤1 current.
- [x] 2.2 Request + `PUT /products/{product}/prices` + auth
      `catalogue.update`. Verificar 422 negativos; 403; R-TEN-05.
- [x] 2.3 Edit Inertia: `current_price` + `price_history`. Verificar
      Feature Edit.

## 3. Frontend

- [x] 3.1 Tab Precios en Edit + `ProductPricesPanel` (form vigente +
      histórico RO). Verificar source/UI.
- [x] 3.2 i18n es/en/ca + format importes. Verificar sin literales.

## 4. Docs + cierre

- [x] 4.1 `Catalog.md` (Capa 0 entra; modos/tarifas backlog). Verificar
      texto.
- [x] 4.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- Posterior: Capa 1 `pricing_mode`; Capa 2 motores de tarifa.
- E2E 40: no aplica.
