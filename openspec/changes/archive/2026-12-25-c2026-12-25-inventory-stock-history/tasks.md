# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha Inventory, glosario,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Index — saldo 0

- [x] 2.1 `indexQuery` lista última línea aunque
      `result` sea 0; sin movimientos no aparece —
      Feature Index muestra 0 y negativo
- [x] 2.2 Show de fila a 0 con movimientos abre
      detalle de celdas — Feature show
- [x] 2.3 Actualizar tests de existencias que
      esperaban ocultar 0 — Feature Index

## 3. HTTP histórico

- [x] 3.1 Rutas GET history y history/table **antes**
      de `{product}/{store}`; `inventory.view` —
      Feature 403, guest OK, V-21
- [x] 3.2 Query del producto, todos los almacenes,
      R-TEN-05 — Feature aislamiento y dos almacenes
- [x] 3.3 Columnas fecha, almacén, tipo, cantidad
      con signo, saldo, celda; sin mapa celda vacía;
      sin `created_by` — Feature table
- [x] 3.4 Filtros date_between, almacén, tipo, celda;
      orden `created_at`/`id` desc — Feature filtros
- [x] 3.5 Producto de otra company → 404 — Feature
      R-TEN-05

## 4. Frontend e i18n

- [x] 4.1 CTA histórico en Acciones del Index,
      visible con `inventory.view`; ojo de detalle
      sigue `viewAny` — Feature Inertia Index
- [x] 4.2 Página History ServerTable; cabecera con
      producto; filtros — Feature Inertia
- [x] 4.3 i18n es/en/ca de histórico, CTA y columnas
      — verificar lang files
- [x] 4.4 Abrir línea sigue yendo al detalle de
      celdas, no al histórico — Feature Inertia Show

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-07 histórico con `inventory.view` —
      cubierto en 3.1
- [x] 5.2 V-21 Feature plantilla §13 en history y
      history/table — cubierto en 3.1
- [x] 5.3 R-TEN-05 — cubierto en 3.2 y 3.5
- [x] 5.4 V-01 no: este corte lee kardex, no lo mueve
- [x] 5.5 V-08 no: sin ítem de menú nuevo

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests Inventario,
      alta e histórico en verde; sin wipe BD local
- [x] 6.2 NonGoals: sin listado de empresa, sin
      usuario, sin documento, sin pantalla StockTotal

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D1–D6).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
