# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Ampliar — backend

- [x] 2.1 Action `ExpandStoreBins`: reutilizar expander y
      tope 2000; saltar withTrashed; insertar libres
      Active; `created = 0` → error; unique race aborta;
      Generar intacto — Feature alargar pasillo, skip
      Inactive/eliminado, cero nuevos, ancho distinto
- [x] 2.2 Preview expand: `created`, `skipped`, muestra;
      no inserta — Feature preview
- [x] 2.3 Rutas D2 antes de `{bin}`; FormRequests;
      Policy `create` — verificar `route:list --path=stocks`
      y `AdminUriPrefixTest`
- [x] 2.4 R-TEN-05 + 403 sin `stores.update` + V-21
      módulo off en expand — verde
- [x] 2.5 Auditable en huecos ampliados — verificar
      `created_by`
- [x] 2.6 Generar sigue abortando si hay choque —
      Feature de la 4 en verde

## 3. Ampliar — frontend

- [x] 3.1 CTA Ampliar en `ViewActionBar` junto a Añadir y
      Generar — Feature Inertia CTA arriba
- [x] 3.2 Diálogo Ampliar: rangos; preview nuevos vs
      existentes; Confirmar off si created = 0; i18n
      es/en/ca — Feature recorrido
- [x] 3.3 Tras ampliar, ServerTable se refresca in situ
      (R-FE-10); Generar y Añadir siguen igual — verificar

## 4. Vinculaciones (playbook §6 — sí)

- [x] 4.1 V-07 Policy `StoreBin::create` + `stores.update`
      — cubierto en 2.4
- [x] 4.2 V-20 Auditable create ampliado — cubierto en 2.5
- [x] 4.3 V-21 Feature plantilla §13 en rutas expand —
      cubierto en 2.4
- [x] 4.4 R-TEN-05 expand HTTP — cubierto en 2.4

## 5. Cierre calidad

- [x] 5.1 Pint dirty + PHPStan + tests Bin + generate +
      expand en verde; sin wipe BD local
- [x] 5.2 NonGoals: Generar aborta; sin borrar; sin
      apagar mapa; sin stock; sin Functionality nueva

## Workflow follow-up

- Archivar `c2026-12-23-inventory-store-bin-generator` si
  sigue abierto, antes de `/opsx-apply` de este change.
- Revisión humana de Luis antes de apply.
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
