# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha Inventory, glosario,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Datos (playbook §3)

- [x] 2.1 Sin migración de esquema ni factory nueva:
      reutilizar `Stock`, `Product`, `Store`. Verificar
      que no hay migrate en este change

## 3. HTTP del puesto (playbook §4)

- [x] 3.1 Rutas GET `inventory/movements`,
      `inventory/products/search` y
      `inventory/products/{product}/stores` **antes**
      de `{product}/{store}`; quitar GET
      `inventory/create`. Verificar URIs
      `/admin/stocks/inventory/movements` y 404 en
      `/create`
- [x] 3.2 Puesto, search, stores, bins y POST exigen
      `inventory.create` y `module:stocks`. Feature:
      403 sin create; guest con solo view no abre
      el puesto; V-21 capas
- [x] 3.3 Search JSON: company de sesión,
      `stock_management`, nombre/`ref`/`manual_ref`;
      `q` vacío → `[]`; tope 20. Feature búsqueda y
      R-TEN-05
- [x] 3.4 Stores JSON: almacenes Active con saldo
      del artículo, incluido 0; producto ajeno o
      sin `stock_management` → 404. Feature lista
      y aislamiento
- [x] 3.5 GET movements entrega últimos 5 `Stock` de
      la company (`created_at`/`id` desc), también
      sin artículo; `?product=` precarga si es
      válido. Feature últimos 5 y aislamiento
- [x] 3.6 Tras POST redirigir a movements con
      `product`, `store`, `movement` y `bin` si hay
      mapa; cantidad no en query. Feature no vuelve
      al Index. RecordStock/TransferStock sin
      cambiar reglas (V-01)
- [x] 3.7 Producto o almacén de otra company en
      query, search, stores o POST → 404/rechazo.
      Feature R-TEN-05

## 4. Frontend e i18n (playbook §5)

- [x] 4.1 CTA del Index visita
      `/admin/stocks/inventory/movements` vacío;
      fila con `inventory.create` visita
      `?product=` sin almacén. Feature Inertia
      Index
- [x] 4.2 Página Movements: buscador, últimos 5,
      tabla de almacenes, form al elegir almacén;
      elegir artículo carga sin Mostrar. Feature
      Inertia
- [x] 4.3 Traspaso `x`: almacén elegido = origen;
      pedir destino y celdas si hay mapa. Feature
      Inertia/POST traspaso
- [x] 4.4 Tras Guardar: mismos product/store/type/
      bin; cantidad lista para otra; saldos y
      últimos 5 refrescados. Feature redirect
- [x] 4.5 Adaptar `InventoryMovementForm` al puesto
      (origen fijo en `x`); form-layout-polish en
      el form. Quitar página Create. Verificar que
      Create ya no se renderiza
- [x] 4.6 i18n es/en/ca del puesto, buscador,
      almacenes, últimos 5 y CTA. Verificar lang
      files
- [x] 4.7 Guest Index: histórico visible, sin CTA
      de alta y sin acceso de fila al puesto.
      Feature Inertia Index

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-01: POST sigue apuntando kardex vía
      RecordStock/TransferStock — cubierto en 3.6
- [x] 5.2 V-07: puesto con `inventory.create` —
      cubierto en 3.2
- [x] 5.3 V-21: Feature plantilla §13 en
      movements, search y stores — cubierto en 3.2
- [x] 5.4 R-TEN-05 — cubierto en 3.3, 3.4, 3.5 y 3.7
- [x] 5.5 V-08 no: sin ítem de menú nuevo
- [x] 5.6 E2E N/A (`e2e.md` §4)

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests Inventario,
      alta, histórico y puesto en verde; sin wipe
      de la BD local
- [x] 6.2 NonGoals: sin observaciones, documento,
      empleado; sin listado de empresa; sin
      pantalla StockTotal; sin traspaso entre
      celdas del mismo almacén

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D1–D7).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
