Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-20-catalogue-productos-premium
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (V-21 Premium sin «sin permiso»; Feature HTTP
  de margen no es espejo de tarifa) + **LOW** (diálogo edición con %
  vacío; fallback `can?.update ?? true`; `*TableRequest` huérfanos).
  **Todas** las observaciones MEDIUM y LOW de ese 25 deben quedar
  resueltas. No reabrir diseño.
Contrato: `openspec/changes/c2026-12-20-catalogue-productos-premium/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D2: alta % vacío; D3: nested `/admin/products/.../premium-products*`
y PUT `premium-rates`; D4: tab detalle, no ServerTable; V-21 sí).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Productos Premium ya persisten (tablas `*_exclusions`, Actions
upsert/delete, lookup motor, tabs Edit tarifa/margen, secciones
Precios, R-TEN-05 tarifa, docs). El 25 **aprobó con observaciones**.
Este apply cierra solo esas observaciones. No tocar motor, cascada,
Mis CC, replicar ni checkbox PVP.

Hallazgos a cerrar:

1. **MEDIUM (obligatorio)** — Task 3.4 / playbook V-21: la ruta
   Premium nueva debe cubrir módulo off / **sin permiso** / OK.
   `TariffsModuleAccessTest` y `ProfitMarginsModuleAccessTest`
   (`V-21 cubre options Premium de tarifa|margen`) solo hacen OK +
   `products` Inactive. Falta revocar el permiso que gatea options
   (`tariffs.update` / `profit-margins.update`; la policy
   `viewAny` exige `update` del maestro).
2. **MEDIUM (obligatorio)** — Task 6.2 pide el espejo HTTP de 6.1.
   `ProfitMarginProductExclusionTest` cubre alta, R-TEN-05 parcial
   (GET/POST/DELETE) y 403 store. Faltan en HTTP: PUT %, 0 %,
   % igual borra (también vía `PUT premium-rates` de márgenes),
   sin PVP rechazado, PUT cruzado R-TEN-05. Las Actions ya cubren
   alta/0/igual/sin PVP; el hueco es el Feature HTTP.
3. **LOW (obligatorio)** — D2: % vacío al abrir el **alta**.
   `PremiumProductDialog.tsx` también vacía el % en **edición**
   (`[rateField]: ''`). Al editar debe precargar el % de la fila.
4. **LOW (obligatorio)** — `Tariffs/Edit.tsx` y
   `ProfitMargins/Edit.tsx`: `can?.update ?? true` muestra
   mutaciones si falta la prop. Fallback seguro: `?? false`.
5. **LOW (obligatorio)** — `TariffProductExclusionTableRequest` y
   `ProfitMarginProductExclusionTableRequest` no los usa ningún
   controller. D4: tab Premium = tabla de detalle, no
   `<ServerTable>`. `EntityCompletenessTest` ya exceptúa Index de
   esas dos entidades; sigue exigiendo `*TableRequest`.

## Qué hacer

### 1. V-21 Premium «sin permiso» (MEDIUM — obligatorio)

En `tests/Feature/Catalog/TariffsModuleAccessTest.php`, ampliar
`V-21 cubre options Premium de tarifa` (o añadir caso hermano):

- Setup actual (company + `actingTariffsUser` + tariff).
- OK: `GET products.tariffs.premium-products.options` → 200.
- Sin permiso: revocar **`tariffs.update`** (dejar
  `products.access` y el resto de `tariffs.*` si el helper los
  dio). `GET` options → **403**. Restaurar permiso o actor nuevo
  si hace falta el caso Inactive.
- Módulo off: `products` Inactive → 403 (ya existe).

Espejo en `tests/Feature/Catalog/ProfitMarginsModuleAccessTest.php`:
revocar **`profit-margins.update`** → GET
`products.profit-margins.premium-products.options` → 403.

No añadir options al dataset `tariffs routes` / `profit-margins
routes` (esas rutas no llevan `{tariff}` / `{profit_margin}`).
No cambiar policies ni middleware salvo bug real al escribir el
test.

Duplicado V-21 en `TariffProductExclusionTest` /
`ProfitMarginProductExclusionTest`: si se deja, alinearlo también
con el caso sin permiso; si se borra el duplicado, el ModuleAccess
debe quedar completo.

### 2. Feature HTTP Premium margen = espejo de tarifa (MEDIUM — obligatorio)

Ampliar `tests/Feature/Catalog/ProfitMarginProductExclusionTest.php`
tomando como patrón
`tests/Feature/Catalog/TariffProductExclusionTest.php`
(`happy path tab tarifa y Precios; % igual borra; 0%; sin PVP
rechazado` + bloque R-TEN-05 PUT).

Obligatorio en HTTP (no basta el test de Action):

- Tras el alta: `PUT products.profit-margins.premium-products.update`
  con `margin_rate` `0` → fila viva `0.0000`.
- `PUT products.premium-rates.update` (actor `actingCatalogueUser`)
  con `profit_margins: [{ profit_margin_id, margin_rate }]` igual
  al `margin_rate` del maestro → no queda fila viva de ese par.
- `PUT products.prices.sync` **no** altera un Premium de margen
  ya persistido (mismo assert que tarifa).
- POST store sin PVP (`marginPremiumReadyProduct` sin price) →
  redirect + `assertSessionHasErrors(['product_id'])`.
- R-TEN-05: `PUT` cruzado
  `[$marginA, $rowB]` → 404; `rowB` intacta. Completar también
  `PUT` de margen B si aún no está.

Opcional útil, no sustituye lo anterior: GET options tras el alta
`assertJsonMissing` el producto ya Premium.

No cambiar upsert/Actions salvo bug demostrado por el nuevo Pest.

### 3. Diálogo edición precarga el % (LOW — obligatorio)

En `resources/js/Pages/Catalog/components/PremiumProductDialog.tsx`:

- **Alta** (`row === null`): % vacío (D2 / v1).
- **Edición**: al abrir, `[rateField]` = `row.discount_rate` o
  `row.margin_rate` según `rateField` (string; vacío solo si
  faltara el dato).
- No cambiar el POST/PUT ni el buscador de alta.

Si el test source de Edit/panel se amplía, un `toContain` no basta
como única prueba de UX; el código debe precargar.

### 4. Fallback `can.update` (LOW — obligatorio)

En `resources/js/Pages/Catalog/Tariffs/Edit.tsx` y
`ProfitMargins/Edit.tsx`:

- `const canUpdate = can?.update ?? false;`
- El controller ya envía `can.update`; no cambiar authz backend.

No tocar defaults de `ProductPricesPanel` (`canUpdate` /
`canManagePremium`): no eran hallazgo de este 25.

### 5. Quitar `*TableRequest` huérfanos (LOW — obligatorio)

D4: el tab Premium **no** es ServerTable. No crear rutas `*/table`
ni Index Inertia para exclusiones.

- Borrar
  `app/Domains/Catalog/Http/Requests/TariffProductExclusionTableRequest.php`
  y
  `app/Domains/Catalog/Http/Requests/ProfitMarginProductExclusionTableRequest.php`.
- En `tests/Architecture/EntityCompletenessTest.php`, para
  `TariffProductExclusion` y `ProfitMarginProductExclusion`, no
  exigir `{Entity}TableRequest.php` (misma lista de excepciones
  nested que ya omite Index). El resto de entidades no se toca.
- **Prohibido** “arreglar” el rojo preexistente de
  `EntityCompletenessTest` (ProductPrice, pivotes Admin, Calendar,
  etc.). Eso no es de este change.

Conservar Policy, Factory, Store/Update Request, Resource,
Controller y Feature `*ProductExclusionTest`.

## Verificación

```text
php artisan test --compact tests/Feature/Catalog/TariffsModuleAccessTest.php tests/Feature/Catalog/ProfitMarginsModuleAccessTest.php tests/Feature/Catalog/TariffProductExclusionTest.php tests/Feature/Catalog/ProfitMarginProductExclusionTest.php tests/Feature/Catalog/UpsertTariffProductExclusionTest.php tests/Feature/Catalog/UpsertProfitMarginProductExclusionTest.php tests/Feature/Catalog/ProductPricesTest.php tests/Feature/Admin/ResolveStartingSalePriceTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado.

Correr cada fichero Pest **solo o en lotes pequeños** (un artisan
test con muchos paths a la vez se ha colgado en este entorno).

## Fuera de alcance

- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.
- Motor, cascada CC→CP, pactado, Mis CC, replicar, checkbox PVP.
- Functionality/permiso nuevos.
- Defaults `can*` de `ProductPricesPanel`.
- Rojo global preexistente de `EntityCompletenessTest` ajeno a
  las dos exclusiones Premium.
- Super Admin / `Gate::before` (patrón ya aceptado: perímetro =
  `BelongsToCompany` en el binding).

## Gate de salida

- [ ] V-21 options Premium tarifa **y** margen: OK + sin
      `*.update` → 403 + módulo `products` Inactive → 403.
- [ ] Feature HTTP margen: PUT 0 %, % igual (tab y/o
      `premium-rates`) borra, PUT prices no toca Premium, sin PVP
      rechazado, PUT cruzado 404.
- [ ] Diálogo alta % vacío; edición precarga el % de la fila.
- [ ] Edit tarifa/margen: `can?.update ?? false`.
- [ ] Sin `*ProductExclusionTableRequest`; EntityCompleteness no
      los exige para esas dos entidades; sin ServerTable nuevo.
- [ ] Suites listadas verdes; OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
