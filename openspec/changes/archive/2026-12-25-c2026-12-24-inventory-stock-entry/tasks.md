# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha Inventory, glosario, capabilities-map y
      module-map; ajustar solo si 20 detecta desvío vs specs

## 2. Datos — operation y StockTotal

- [x] 2.1 Migración `stocks.operation` (`s`/`r`) + backfill desde el
      signo del tipo — Feature: líneas viejas quedan `s` o `r`
- [x] 2.2 Migración `stock_totals` unique company+producto+almacén,
      `total` decimal(20,3), Auditable, sin soft delete + backfill
      desde el último `result` — Feature esquema + unique
- [x] 2.3 Modelo `StockTotal` + factory; `Stock` fillable/cast
      `operation` — tests usan factory
- [x] 2.4 R-TEN-05 de `StockTotal` — Feature aislamiento cruzado

## 3. Actions y saldo de celda

- [x] 3.1 `RecordStock` persiste `operation` y actualiza `StockTotal`;
      sigue rechazando `x` — Feature s/r/y + StockTotal = result
- [x] 3.2 `TransferStock`: dos líneas, origen resta, destino suma,
      lock de almacenes por id, celdas si hay mapa, mismo almacén
      rechazado, origen puede quedar negativo — Feature traspaso
- [x] 3.3 `StockBalance` suma celdas por `operation` — Feature
      saldo de celda tras traspaso
- [x] 3.4 V-01 cuadre kardex + consolidado tras alta y traspaso —
      Feature integración

## 4. HTTP, policy y FormRequest

- [x] 4.1 Policy `create` → `inventory.create`; rutas GET create,
      POST store y GET bins **antes** de `{product}/{store}` —
      Feature 403, guest, V-21
- [x] 4.2 FormRequest: producto `stock_management` de la company,
      tipo Active, qty > 0, almacén Active, celda según mapa;
      traspaso origen ≠ destino — Feature validación
- [x] 4.3 Create props: productos, tipos Active, almacenes Active;
      bins JSON Active del almacén — Feature Inertia create + JSON
- [x] 4.4 Store llama `RecordStock` o `TransferStock` y redirige
      al Index — Feature POST feliz + primer movimiento visible
      en Inventario si saldo ≠ 0

## 5. Frontend e i18n

- [x] 5.1 CTA alta arriba en Index si `inventory.create`; guest
      no lo ve — Feature Inertia Index
- [x] 5.2 Página Create `RecordEditLayout`; form-layout-polish;
      unidad solo lectura; campos de traspaso al elegir `x`;
      celda si hay mapa; sin observaciones — Feature Inertia
- [x] 5.3 i18n es/en/ca de alta, traspaso y errores — verificar
      lang files

## 6. Vinculaciones (playbook §6 — sí)

- [x] 6.1 V-01 mueve stock — cubierto en 3.4
- [x] 6.2 V-07 `inventory.create` en HTTP — cubierto en 4.1
- [x] 6.3 V-21 Feature plantilla §13 en create/store/bins —
      cubierto en 4.1
- [x] 6.4 R-TEN-05 — cubierto en 2.4 y POST de otra company

## 7. Cierre calidad

- [x] 7.1 Pint dirty + PHPStan + tests de alta, kardex e
      Inventario en verde; sin wipe BD local
- [x] 7.2 NonGoals: sin histórico, sin observaciones, sin
      traspaso mismo almacén, sin pantalla StockTotal

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D1–D7).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
