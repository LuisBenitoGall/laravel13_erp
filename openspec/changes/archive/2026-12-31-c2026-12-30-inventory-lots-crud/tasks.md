# Tasks

## 1. Docs (playbook §1 / §8)

- [x] 1.1 Ficha Inventory: alcance CRUD Lotes, Functionality
      `lots`, permisos, vacío por almacén, código CI,
      checklist V-01..V-21. Verificar texto alineado a specs
- [x] 1.2 Glosario `Lot` + Functionality `lots`; module-map
      Inventory. Verificar naming `Lot` / `lots`

## 2. Datos y registro (playbook §3 / §8)

- [x] 2.1 Sin migración de tabla nueva. Verificar `lots.code`
      y unique actuales siguen; restore CI de soft-deleted
      cubierto en Action (`LOWER(code)`)
- [x] 2.2 Alta Functionality `lots` + 5 permisos
      (auto-provisión) + menú tras Inventario.
      Seed: solo manager
      (`SyncManagerPermissionsForCompany`).
      No tocar plantilla guest (queda vacía).
      Verificar menú, `RealignMenuCatalog`
      orden stores, inventory, lots, y
      `CompanyRolesTest` / `PlatformRolesTest`
      (guest 0 permisos)
- [x] 2.3 `MenuFunctionalityHref` slug `lots` →
      `/admin/stocks/lots`. Verificar href del menú
- [x] 2.4 `AdminCatalogSeeder` registra `lots` tras
      `inventory`. Verificar seed
- [x] 2.5 Helpers `InventoryTesting`: `ensureStocksCatalog`
      crea `lots`; `lotsPermissions`; `actingLotsUser`.
      Verificar helpers usables en Feature

## 3. Backend Lotes (playbook §4)

- [x] 3.1 Policy `Lot` pasa a `lots.*` + tenant. Sin método
      `update`. Verificar R-TEN-05 y 403 sin permiso
- [x] 3.2 Validación código: trim, guardar case informado,
      regex `^[A-Za-z0-9_-]{1,50}$`, ≠ `1`, unique CI
      (`LOWER(code)`) en FormRequest y CreateLot dentro
      de transacción. QueryException unique →
      ValidationException. Verificar Feature duplicado
      exacto, solo case, límites 1/50, inválidos, `1`,
      trim y `01`
- [x] 3.3 Action CreateLot manual (company, flags,
      no trashed, saldo 0). Restore si soft-deleted
      mismo company+producto+`LOWER(code)` (mismo id
      e histórico). Verificar Feature alta vacía y
      restore
- [x] 3.4 Bootstrap `systemBootstrap` del `1`: restaurar
      `1` soft-deleted. Verificar Feature restore del
      `1` tras borrado + entrada con flag off
- [x] 3.5 Action DeleteLot: `lots.delete`, lock,
      recálculo por almacén en transacción, vacío
      solo si todos los almacenes están a 0, solo
      soft delete. Segundo DELETE o trashed → 404.
      Saldo ≠ 0: ValidationException / redirect
      con error en `lot` (no `lot_id`/`code`/
      `delete`). Verificar
      `assertSessionHasErrors('lot')`, lote
      vivo y UI con el error; rechazo si
      negativo y caso +5/−5
- [x] 3.6 Index table productos `batch_management` +
      endpoint sublíneas
      `/admin/stocks/lots/products/{product}/lots`
      (`lots.view`). JSON
      `{data:[{id,code,created_at,balance,locations,can_delete}]}`.
      `lots_count` solo vivos. Sublíneas orden
      `LOWER(code)` + `id`. Locations: almacenes
      no trashed, incluidos Inactive, saldo ≠ 0.
      Ver usa `can.viewAny` de props, no del
      JSON. Producto ajeno/sin flag/trashed →
      404. Verificar Feature listado
- [x] 3.7 Create: props `products` elegibles; POST
      redirect Index + success; errores
      `product_id`/`code`. Verificar Feature
- [x] 3.8 Histórico de lote (`lots.viewAny`):
      reutilizar página/Resource/Request; props
      `lot`, `product`, `can`. Verificar solo
      líneas de ese lote y 404 tenant
- [x] 3.9 Rutas `/admin/stocks/lots*` +
      `module:stocks`. Route names D1. Sin
      edit/update. Verificar V-21 y
      `AdminUriPrefixTest`
- [x] 3.10 V-07/V-08: permisos y menú. Flags `can`
      del controller. Verificar actor de test
      con `lots.view`+`lots.viewAny` explícitos
      ve Index/histórico y no crea/borra; sin
      `lots.viewAny` no hay Ver. No sembrar
      guest

## 4. Puesto y kardex (playbook §4)

- [x] 4.1 Endpoint puesto
      `/admin/stocks/inventory/products/{product}/lots`
      (`inventory.create`, `module:stocks`). JSON
      `{data:[{id,code}]}` vivos, orden
      `LOWER(code)` + `id`. Actor sin `lots.view`
      puede listar. Producto ajeno/sin flag/trashed
      → 404. Verificar Feature
- [x] 4.2 `StoreInventoryMovementRequest` +
      `RecordStock`/`TransferStock`: `lot_id` y
      `new_lot_code` según D7; `lot_code`
      prohibido; mutua exclusión; flag off
      prohibidos. Verificar Feature ambos campos,
      flag off con lote, entrada sin lote
- [x] 4.3 Flag on, Sum e InternalReturn (EM/DI):
      exactamente uno de `lot_id`/`new_lot_code`.
      `new_lot_code` vivo duplicado / formato /
      `1` / unique → error en `new_lot_code`;
      trashed → restore. Verificar Feature
- [x] 4.4 Crear lote en puesto exige `lots.create`.
      Verificar 403 HTTP sin ese permiso; elegir
      `lot_id` no exige `lots.create`
- [x] 4.5 Salida/traspaso: `lot_id` opcional;
      `new_lot_code` prohibido; sin `lot_id` FIFO
      solo lotes vivos; fallback =
      `lastCreatedOrStartup` (último vivo del
      producto; `1` solo si no hay ningún
      vivo; no restaurar `1` si hay otros
      vivos); nunca trashed; con `lot_id`
      acotar y permitir negativo en ese lote.
      Verificar Feature: lote con histórico
      vaciado y borrado + salida FIFO sin
      `lot_id` no crea líneas en el trashed;
      fallback al último vivo; fallback al
      `1` solo sin vivos
- [x] 4.6 Traspaso con lote hereda código en destino.
      Verificar Feature
- [x] 4.7 Props Movements: `product.batch_management`,
      contexto `lot`/`lot_id`, `can.create_lot`.
      Redirect recuerda query `lot`. Verificar
      Feature
- [x] 4.8 V-01: entrada sobre lote vacío cuadra kardex y
      `StockTotal`. Verificar integración

## 5. Frontend (playbook §5)

- [x] 5.1 Index Lotes: ServerTable productos + sublíneas
      desplegables; acciones Ver (`can.viewAny`) y
      Eliminar (`can_delete`). Verificar UI columnas
      y JSON D3
- [x] 5.2 Create lote: producto con flag + código.
      Verificar alta vacía y redirect Index
- [x] 5.3 Delete: redirect Index + success; refrescar
      tabla y sublíneas. Verificar UI
- [x] 5.4 Histórico de lote reutiliza columnas del
      histórico de producto. Verificar sin columna
      extra en histórico de producto
- [x] 5.5 Puesto: selector / crear lote según D7;
      precargar query `lot` tras Guardar. Verificar
      flag off sin selector
- [x] 5.6 i18n es/en/ca, claves A–Z. Verificar
      `I18nJsonTest`

## 6. Tests y cierre (playbook §7)

- [x] 6.1 Feature CRUD Lotes + validación CI + restore +
      403 + tenant + Index/sublíneas + Create +
      Delete + History
- [x] 6.2 Feature selector del puesto, contrato de
      request/Actions y recordado de lote
- [x] 6.3 Adaptar tests existentes sin relajar
      seguridad/tenancy:
      `tests/Feature/Inventory/LotTest.php`
      (reescribir «el puesto no pide lote ni muestra
      el código 1», «no hay rutas ni pantallas de
      CRUD de lote» y «batch_management verdadero
      tampoco pide lote»; adaptar «rechaza alta
      manual del código 1» a flag true o
      validación HTTP, sin relajar seguridad);
      `StoresModuleAccessTest` e `InventoryTest`
      (listas exactas de Functionalities/menú
      `stores`, `inventory`, `lots`);
      `StoreMapContractTest` (prefijo de rutas);
      `tests/Architecture/EntityCompletenessTest.php`
      (caso Lot: Controller/Requests/Resource/
      páginas/tests; sin exigir UpdateLotRequest);
      `InventoryTesting.php`
- [x] 6.4 Suites Inventory existentes (Lot, Stock,
      Inventory, Entry, History, Movements) verdes
- [x] 6.5 Pint + PHPStan + `openspec validate`.
      Verificar dirty / analyse / validate
- [x] 6.6 E2E §4: N/A (design). Verificar no hay tasks 40

## Workflow follow-up

- Luis confirmó D1–D9, Gate A y las dos
  precisiones finales (clave `lot`; fallback
  `lastCreatedOrStartup`). Apply cuando lo
  pida.
- Recordar: patrones; renombrar `1`; caducidad/FEFO.
- Archive tras 25 (40 N/A).
