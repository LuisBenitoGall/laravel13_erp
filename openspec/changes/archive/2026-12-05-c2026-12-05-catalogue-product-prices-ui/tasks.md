# Tasks

> Polish UI + `currency_id`. E2E §4: N/A. Sin bloquear save por moneda.

## 1. Datos + backend

- [x] 1.1 Migración `product_prices.currency_id` nullable FK + modelo
      relation. Verificar migrate.
- [x] 1.2 `RecordProductPrice` asigna default company (o null). Verificar
      Feature con/sin defaultCurrency.
- [x] 1.3 Inertia: `default_currency` + history con currency.
      Verificar Feature Edit props.

## 2. Frontend Form kit + panel

- [x] 2.1 `InputGroup` en `Components/Form` + `NumberInput` con
      `text-right` por defecto. Verificar source.
- [x] 2.2 `ProductPricesPanel`: chrome Unidades; InputGroup moneda;
      aviso sin default; layout compacto; histórico con símbolo.
      Verificar source/UI + form-layout-polish.
- [x] 2.3 i18n es/en/ca (ayuda, aviso moneda). Verificar sin literales.

## 3. Docs + cierre

- [x] 3.1 `Catalog.md` (moneda en versiones / UI). Verificar texto.
- [x] 3.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
