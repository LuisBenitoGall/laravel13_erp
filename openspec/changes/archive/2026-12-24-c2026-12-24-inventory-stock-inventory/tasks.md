# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha Inventory, glosario,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Saldos y candado — backend

- [x] 2.1 Lectura de saldo producto+almacén (último
      `result`) y producto+celda (suma con signo) —
      Feature cuadre con `RecordStock`
- [x] 2.2 `UpdateStoreBinStatus` rechaza Inactive si
      cantidad de celda ≠ 0 — Feature candado
- [x] 2.3 R-TEN-05 en lecturas de existencias —
      Feature aislamiento

## 3. Functionality, menú y HTTP Inventario

- [x] 3.1 Functionality `inventory` en `stocks`; 5
      permisos auto; menú tras Almacenes — Feature
      catálogo + SA ve el ítem
- [x] 3.2 Policy + rutas `/admin/stocks/inventory*`
      Index y detalle; `view` vs `viewAny` — Feature
      403, guest solo Index, V-21
- [x] 3.3 Index table: grano producto+almacén; oculta
      0; muestra −; columnas producto, almacén,
      cantidad, unidad — Feature table
- [x] 3.4 Detalle: celdas si hay mapa; sin mapa solo
      saldo almacén — Feature show

## 4. Almacén — existencias

- [x] 4.1 Tab Existencias en Edit: con mapa
      producto+celda; sin mapa producto+almacén;
      oculta 0 — Feature Inertia Edit
- [x] 4.2 Columna cantidad en ServerTable de celdas
      de zona (suma productos; vacía = 0) — Feature
      table bins

## 5. Frontend e i18n

- [x] 5.1 Páginas Index + detalle Inventario;
      ServerTable; i18n es/en/ca — Feature Inertia
- [x] 5.2 Textos UI Celda / Cel·la / Bin y tramo
      `slot`; claves internas pueden seguir `hueco_*`
      — verificar es.json / ca.json / en.json
- [x] 5.3 form-layout-polish no aplica (sin form de
      alta) — N/A en design

## 6. Vinculaciones (playbook §6 — sí)

- [x] 6.1 V-07 Functionality `inventory.*` — cubierto
      en 3.1
- [x] 6.2 V-08 menú Inventario — cubierto en 3.1
- [x] 6.3 V-21 Feature plantilla §13 en rutas de
      Inventario — cubierto en 3.2
- [x] 6.4 R-TEN-05 — cubierto en 2.3
- [x] 6.5 V-01 no: este corte lee stock, no lo mueve

## 7. Cierre calidad

- [x] 7.1 Pint dirty + PHPStan + tests Inventario,
      candado y mapa en verde; sin wipe BD local
- [x] 7.2 NonGoals: sin histórico, sin alta, sin `x`,
      sin StockTotal; nombres internos `StoreBin`

## 8. Correcciones 25

- [x] 8.1 SoftDeletes: Index y Existencias omiten
      producto/almacén/celda borrados — Feature
- [x] 8.2 Existencias unmapped proyecta `product_name` y
      `quantity`; sort 200 — Feature + SELECT con alias
- [x] 8.3 Whitelist header filter/sort = columnas UI
      (Index, Show celdas, Existencias, bins zona)
- [x] 8.4 V-21 dataset Inventario show + show.table;
      V-21 `stores.stock.table`
- [x] 8.5 Cantidad por celda set-based; sin `selectSub`
      correlacionado
- [x] 8.6 Toast candado; título Show con nombre;
      tests guest table / candado negativo / R-TEN-05
      tables
- [x] 8.7 Pint dirty + PHPStan + suites de § Verificación

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D1–D6).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
