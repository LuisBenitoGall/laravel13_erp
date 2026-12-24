# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`,
      capabilities-map y module-map Inventory; ajustar solo si
      20 detecta desvío vs specs

## 2. Store — Edit, has_map y enable

- [x] 2.1 `StoreResource` expone `has_map`; Edit recibe el flag.
      PUT/POST Store siguen rechazando `has_map` — verificar
      Feature alta sigue `has_map` false y PUT con `has_map`
      error
- [x] 2.2 Ruta `PATCH /admin/stocks/stores/{store}/map` +
      `EnableStoreMap`; Policy `stores.update`; 404/denegado
      cross-company — verificar Feature enable y R-TEN-05
- [x] 2.3 Actualizar `StoreTest`: Create/Index sin mapa; Edit
      puede mostrar tab Zonas — verde

## 3. StoreZone — backend HTTP

- [x] 3.1 Policy `StoreZone` (company + `stores.update` del
      padre); FormRequests store/update; Resource con
      `has_bins` (incluye trashed); binding `{zone}` scoped
      al `{store}` — verificar 404 si zona de otro almacén
- [x] 3.2 Rutas design D3 en `inventory.php` (`table` antes
      de `{zone}`); sin DELETE — verificar `route:list
      --path=stocks` y `AdminUriPrefixTest`
- [x] 3.3 `UpdateStoreZone`: unique code; plantilla bloqueada
      si hay huecos withTrashed; rename cascada vivos y
      eliminados; colisión aborta todo — verificar Feature
      de esos escenarios
- [x] 3.4 Controller table ServerTable scoped al store;
      store/update delegan Actions — verificar Feature alta,
      dos plantillas, sin mapa → rechazo
- [x] 3.5 R-TEN-05 + 403 sin `stores.update` + V-21 módulo
      off en rutas nested — verde
- [x] 3.6 Auditable en update de zona — verificar
      `updated_by`

## 4. Store — frontend

- [x] 4.1 Edit `RecordEditLayout` tabs General | Zonas;
      Create sin tabs — verificar Feature Inertia Edit
      contiene tabs y Create no
- [x] 4.2 Tab Zonas: encender mapa; ServerTable nested;
      diálogo alta/edición; checkboxes de segmentos +
      preview código; plantilla readonly si `has_bins`;
      sin botón borrar; i18n es/en/ca — verificar recorrido
      Feature o Inertia
- [x] 4.3 Mutaciones de zona refrescan la tabla in situ
      (R-FE-10) — verificar sin remount del Edit

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-07 Policy `StoreZone` + `stores.update` (sin
      permisos nuevos) — cubierto en 3.5
- [x] 5.2 V-20 Auditable update zona — cubierto en 3.6
- [x] 5.3 V-21 Feature plantilla §13 en rutas nested —
      cubierto en 3.5
- [x] 5.4 R-TEN-05 StoreZone HTTP — cubierto en 3.5

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests del change (Store +
      Zone + Bin contrato) en verde; sin wipe BD local
- [x] 6.2 NonGoals: sin delete zona, sin CRUD huecos, sin
      canvas, sin apagar mapa, sin Functionality nueva

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply`.
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
