# Tasks

## 1. Registro normativo (docs)

- [x] 1.1 Glosario: `ref` / `manual_ref` / Functionality `product-patterns`
      (menú «Artículos patrones»); actualizar fila Module Products —
      verificar entradas en `docs/standards/glossary.md`
- [x] 1.2 `docs/modules/Catalog.md`: alcance ref + patrones; entidades;
      permisos; checklist V-04/V-07/V-08/V-21; quitar «SKU/código» de No
      entra — verificar ficha alineada al design
- [x] 1.3 `module-map.md`: anotar `NumberingPattern` en Admin Shared —
      verificar sin arista nueva Catalog→Admin

## 2. Datos — NumberingPattern + contadores

- [x] 2.1 Migración `numbering_patterns` (D1) + Model Admin
      `NumberingPattern` + enums `NumberingDocType` / status + Factory;
      verificar migrate local/test
- [x] 2.2 Migración alter `document_numbers`: `pattern_id`, `period`,
      nuevo unique (D3); ajustar `NumberingServiceTest` stub si rompe;
      verificar migrate + test kernel numeración
- [x] 2.3 Ampliar `NumberingService` + `DocumentNumber`: next con patrón,
      render segmentos, FOR UPDATE por patrón; Unit/Feature concurrencia
      (V-04); verificar tests verdes

## 3. Module / menú / authz (V-07, V-08, V-21)

- [x] 3.1 `RealignMenuCatalog`: Functionality `product-patterns`; map
      sort; href `/admin/products/patterns`; permisos + sync manager;
      verificar menú Catálogo → Artículos patrones
- [x] 3.2 Policy NumberingPattern (doc_type product en CRUD Catalog) +
      Feature V-21 `/admin/products/patterns*`; verificar tests

## 4. Backend — CRUD product-patterns

- [x] 4.1 Actions Create/Update/Delete; FormRequests (≥1 digits;
      segments solo create; is_default); Controller + table; rutas
      `/admin/products/patterns*` antes de `{product}`; verificar
      `route:list`
- [x] 4.2 Feature Pest: CRUD; rechazo sin digits; segmentos inmutables;
      R-TEN-05; soft delete; filtro solo `doc_type=product`; verificar
      tests

## 5. Frontend — patrones

- [x] 5.1 Tipos TS; Index ServerTable (name, preview, status); i18n
      es/en; verificar Index monta
- [x] 5.2 Create: builder segmentos + preview; Edit: meta + segmentos
      RO; form-layout-polish; verificar create/edit

## 6. Product — ref / manual_ref / asignación Edit

- [x] 6.1 Migración `products`: `ref`, `manual_ref`,
      `numbering_pattern_id` + unique/índices; Model relations; verificar
      migrate
- [x] 6.2 Update Product Action/Request: asignar `ref` vía
      `NumberingService` solo si vacía + patrón Active; `manual_ref`;
      bloquear regeneración; Feature Pest asignación / inmutabilidad /
      Create sin ref / R-TEN-05; verificar tests
- [x] 6.3 UI Product Edit: `manual_ref`; Select patrón si sin `ref`;
      `ref` RO si asignada; Index opcional columna `ref` si cabe;
      verificar Edit

## 7. Calidad

- [x] 7.1 Pint (`--dirty --format agent`) + PHPStan; suite filtrada del
      change en verde (`php artisan test --compact` patrones /
      Numbering / Product ref)

## Notas de implementación (20) — revisar en 10 / 25

- **A/B — capa HTTP del CRUD (2.1 / 4.1):** el model vive en Admin
  (`NumberingPattern`), pero Controller/Requests/Resource/páginas están en
  Catalog como `ProductPattern*`. Opción A cerrada: `EntityCompletenessTest`
  mapea `Admin/NumberingPattern` → artefactos Catalog `ProductPattern*`
  (LOW 20-correcciones).
- **R-DOM-03 (2.3 / 6.2):** el design dice «Action llama
  NumberingService»; como los Services son privados del dominio, Catalog
  usa la Action pública Admin `AllocateDocumentNumber` (delegación pura).
  El preview se expone como `NumberingPattern::preview()` (model público),
  no importando `Admin\Support` desde Catalog.
- **A/B — colisión de `ref` (6.2):** si el número emitido ya existe en otro
  producto no borrado de la company (p. ej. dos patrones con mismos
  literales), A = rechazo de validación en `numbering_pattern_id` y
  rollback del contador (implementado); B = saltar al siguiente número.
- **Límites de validación (4.1) no fijados en design:** máx. 8 segmentos,
  texto ≤ 30 caracteres, ancho digits 1–20 (constantes en
  `StoreProductPatternRequest`). Confirmar o ajustar.
- **Sin patrón por defecto (2.3):** `NumberingService::next()` sin patrón
  Active ni default mantiene el stub legacy `DOCTYPE-n` (`pattern_id`
  null). Product Edit **no** preselecciona el patrón default (evita
  asignar `ref` en un guardado cualquiera).
- **Index Product (6.3):** columna `ref` añadida (sort/filtro) y búsqueda
  global por `ref` y `manual_ref`.
- **Verificación UI:** Pest Inertia (componentes montan) + `tsc` sin
  errores nuevos + `npm run build`; sin revisión visual en navegador.

## LOW 20-correcciones (post-25)

- [x] Contención: tests primera emisión + TX con lock de patrón; nota sqlite
      sin 2 procesos (`NumberingServiceTest`).
- [x] Stub: `lockCompanyAnchor` (companies FOR UPDATE) antes del contador
      con `pattern_id` null; tests stub 1ª/2ª emisión.
- [x] EntityCompleteness opción A: mapa NumberingPattern → ProductPattern*.
- [x] UI: input `ref` RO con fondo `bg-slate-50` (fuera del brief LOW;
      pedido Luis).

## Workflow follow-up

- Re-auditoría **25-architecture-review** → 30-testing / archive (sin 40; E2E N/A).
