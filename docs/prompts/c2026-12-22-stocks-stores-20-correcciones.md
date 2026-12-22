Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-22-stocks-stores
Origen: informe 25-architecture-review (**RETURN TO IMPLEMENTATION**).
Corrección **HIGH** (delete Index recarga ServerTable; D9 / task 4.4 /
  R-FE-10) + **MEDIUM** (unique slug; acciones Index según permiso;
  R-TEN-05 PATCH; no-promoción al borrar featured; town_id Active) +
  **LOW** (`fieldKey` ancho/alto; geo con `stores.update`).
  **Todas** las observaciones HIGH, MEDIUM y LOW de ese 25 deben
  quedar resueltas. No reabrir diseño.
Contrato: `openspec/changes/c2026-12-22-stocks-stores/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D3 schema; D5 featured ≤1 por company+tipo, sin auto-promoción;
D6 geo `stores.create` **o** `stores.update`; D8 UniqueSlug + slug
inmutable; D9 Index ServerTable, featured estrella, delete in situ
R-FE-10, acciones según permiso; URI `/admin/stocks/stores*`).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.
PHP de Laragon: `C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe`.

## Contexto

CRUD Store ya persiste: dominio Inventory, Module Optional `stocks`,
Functionality `stores`, migración `stores`, Actions, Policy, geo D6,
usable D7, UniqueSlug en alta, Index/Create/Edit, V-21, R-TEN-05
GET/PUT/DELETE, menú `/admin/stocks/stores`. Pest de contraste del 25:
`StoreTest` 12 passed; `StoresModuleAccessTest` 20 passed;
`AdminUriPrefixTest` 3 passed.

El 25 **devolvió** el change: el delete del Index incumple D9 /
task 4.4 / R-FE-10. Este apply cierra ese bloqueante **y** el resto
de observaciones. No tocar stock, ubicaciones, código/teléfono/flags
ni maestros Catalog.

Hallazgos a cerrar:

1. **HIGH (obligatorio)** — D9 / R-FE-10: delete persiste sin recargar
   ni remontar `<ServerTable>`. `StoreController::destroy` responde
   `RedirectResponse` a `stocks.stores.index`. `Index.tsx` usa
   `router.delete`. Inertia sigue el redirect y remonta la tabla;
   `ctx.removeRow()` del `onSuccess` llega tarde. Featured sí cumple
   (`patchJson` + `updateRow` / `updateMatchingRows`). El test de
   fuente solo hace grep de `ctx.removeRow`.
2. **MEDIUM (obligatorio)** — Spec slug único por company entre no
   eliminados. `CreateStore` usa UniqueSlug; la migración solo tiene
   índice `(company_id, slug)`, sin unique. Tariff/Family sí declaran
   unique `(company_id, slug, deleted_at)`. Carrera de dos altas con
   el mismo nombre.
3. **MEDIUM (obligatorio)** — D9: acciones de Index «según permiso».
   `Index.tsx` muestra toggle, estrella, edit, delete y «Nuevo
   almacén» sin `can`. El backend ya responde 403.
4. **MEDIUM (obligatorio)** — R-TEN-05 Feature cubre table/edit/PUT/
   DELETE cruzados. Faltan PATCH `status` y PATCH `featured` de un
   almacén de otra company → 404 y fila intacta.
5. **MEDIUM (obligatorio)** — Spec: borrar el featured **no**
   promociona otro. `DeleteStore` solo hace soft delete; falta
   Feature de esa invariante (sí está la de desactivar).
6. **MEDIUM (obligatorio)** — `town_id` en Store/Update Request:
   `exists` + `deleted_at` null, sin `status` Active. La cascada geo
   solo lista Active. Un POST directo puede anclar población Inactive.
7. **LOW (obligatorio)** — `StoreForm.tsx`: Field de ancho y alto sin
   `fieldKey="width_m"` / `fieldKey="height_m"`. El derive cae a
   `width`/`height` desde `htmlFor`.
8. **LOW (obligatorio)** — D6 autoriza geo con `stores.create` **o**
   `stores.update`. El Feature solo cubre `stores.create`.

## Qué hacer

### 1. Delete in situ R-FE-10 (HIGH — obligatorio)

Patrón de este change (no copiar el `router.delete` + redirect de
Tariff/Products):

- `Index.tsx`: `deleteJson` de `@/lib/http` a
  `/admin/stocks/stores/${id}` (mismo helper CSRF que `patchJson`).
  Tras OK: `ctx.removeRow()`. Error: toast. **Prohibido**
  `router.delete`, `router.reload`, `setTableKey`.
- `StoreController::destroy`: si la request pide JSON
  (`Accept: application/json` / `wantsJson()`), devolver **204**
  vacío (o JSON 200 sin cuerpo Inertia). `deleteJson` admite 204.
  Conservar el **redirect** a `stocks.stores.index` cuando **no** es
  JSON, para no romper el Feature actual
  `$this->delete(...)->assertRedirect(...)`.
- Featured sigue igual (ya es R-FE-10).
- Actualizar el test de fuente
  `Index marca principal con estrella…`: debe exigir `deleteJson` y
  `ctx.removeRow`; **no** `router.delete` en el delete; seguir
  prohibiendo `setTableKey`.
- Añadir Feature: `deleteJson` / `$this->deleteJson(route(...))` →
  **204**; fila soft-deleted. El DELETE HTML/Inertia sin Accept JSON
  puede seguir en redirect.
- R-TEN-05 DELETE cruzado sigue 404 (con o sin JSON).

No cambiar `DeleteStore` salvo bug demostrado.

### 2. Unique slug en BD (MEDIUM — obligatorio)

R-BD-07: **no** reescribir
`2026_12_22_111812_create_stores_table.php` si ya pudo aplicarse en
local. Nueva migración forward, p. ej.
`add_unique_stores_company_slug_deleted`, unique
`['company_id', 'slug', 'deleted_at']` nombre
`stores_company_slug_deleted_unique` (mismo patrón que
`tariffs_company_slug_deleted_unique`). Conservar los índices D3
existentes.

En local: `php artisan migrate` (forward). Tests: RefreshDatabase
recoge la migración nueva.

`CreateStore`: UniqueSlug se mantiene. Si el unique dispara
`QueryException` / unique violation, reintentar UniqueSlug dentro de
la misma transacción (lock de filas de slug de la company es
aceptable). No regenerar slug en update.

Feature: dos altas con el mismo nombre → slugs distintos; ambos
vivos. Soft-deleted libera el slug (alta nueva puede reutilizarlo),
alineado a UniqueSlug + unique con `deleted_at`.

### 3. Acciones Index según permiso (MEDIUM — obligatorio)

`StoreController::index` envía `can` como Gallery/Units/Calendars:

```php
'can' => [
    'create' => $request->user()?->can('stores.create') ?? false,
    'update' => $request->user()?->can('stores.update') ?? false,
    'delete' => $request->user()?->can('stores.delete') ?? false,
],
```

`Index.tsx`:

- Botón «Nuevo almacén» solo si `can.create`.
- Toggle status, estrella featured y Edit solo si `can.update`.
- Delete solo si `can.delete`.
- Fallback seguro: `can?.update ?? false` (nunca `?? true`).

Feature Inertia Index: actor con todos los permisos ve
`can.create/update/delete` true. Actor solo `stores.view` (+
`stocks.access`): los tres `can.*` false. No hace falta E2E.

No compartir un mapa global de permisos en
`HandleInertiaRequests`.

### 4. R-TEN-05 PATCH status/featured (MEDIUM — obligatorio)

En `StoreTest`, ampliar `aísla almacenes entre companies`:

- Actor company A. `PATCH` `stocks.stores.status` de `storeB` → 404;
  `storeB` status intacto.
- `PATCH` `stocks.stores.featured` de `storeB` → 404; `storeB`
  featured intacto.

El binding `BelongsToCompany` ya debe producir 404; el test cierra
la regresión. No cambiar el scope.

### 5. Borrar featured no promociona (MEDIUM — obligatorio)

Feature en `StoreTest` (puede ir junto al test de featured):

- Dos regulares Active; marcar el primero featured.
- `DELETE` el featured (JSON 204 o el delete que deje el Feature
  coherente).
- El segundo regular sigue `featured = false`. Ningún otro de ese
  tipo queda featured.
- Featured de **otro** tipo (incident) no se toca.

### 6. `town_id` solo población Active (MEDIUM — obligatorio)

En `StoreStoreRequest` y `UpdateStoreRequest`, el `Rule::exists` de
`town_id` exige `deleted_at` null **y** `status` =
`GeographyStatus::Active`.

Feature: POST/PUT con `town_id` de Town Inactive (no borrada) →
error de validación `town_id`. Town Active sigue OK (el test de
dirección actual).

No escribir Town desde Inventory.

### 7. `fieldKey` ancho/alto (LOW — obligatorio)

En `StoreForm.tsx`:

- Field ancho: `fieldKey="width_m"`.
- Field alto: `fieldKey="height_m"`.

Largo ya tiene `fieldKey="length_m"`. No cambiar layout ni i18n.

### 8. Geo con solo `stores.update` (LOW — obligatorio)

En `StoreTest`, el caso `cascada geo usable con stores.create o
stores.update`: además del actor con `stores.create`, un actor con
`stocks.access` + `stores.update` (sin create) → GET geo countries /
provinces / towns **200**. Sin create ni update → 403 (ya cubierto
en el 403 global).

## Verificación

Correr cada fichero Pest **solo** (un artisan test con muchos paths
a la vez se ha colgado en este entorno):

```text
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan migrate
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoreTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Feature/Inventory/StoresModuleAccessTest.php
C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64\php.exe artisan test --compact tests/Architecture/AdminUriPrefixTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado.

## Fuera de alcance

- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.
- Stock, kardex, ubicaciones, código, teléfono, flags v1, migración v1.
- Reescribir el delete de Tariff/Products/otros Index.
- Unique parcial de `featured` (D5 lo descartó; Action + lock cierran).
- Help contents / seed de HelpTip (el scope `stores` ya está).
- Rojo preexistente de `EntityCompletenessTest` ajeno a Store.
- Super Admin / `Gate::before` (perímetro = `BelongsToCompany`).
- Reescribir proposal.md, design.md, specs.

## Gate de salida

- [ ] Index delete: `deleteJson` + `ctx.removeRow`; destroy JSON →
      204; sin `router.delete` / `setTableKey` / remount.
- [ ] Unique `(company_id, slug, deleted_at)` en migración forward;
      dos altas mismo nombre → slugs distintos.
- [ ] Index recibe `can`; oculta create/update/delete según permiso;
      fallback `?? false`.
- [ ] R-TEN-05: PATCH status y featured cruzados → 404.
- [ ] DELETE del featured regular: el otro regular sigue no featured.
- [ ] POST/PUT `town_id` Inactive → error de validación.
- [ ] `fieldKey` `width_m` y `height_m`.
- [ ] Geo 200 con solo `stores.update`.
- [ ] Suites listadas verdes; OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
