# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Generador — backend

- [x] 2.1 Expansión de rangos (letra suelta / número mismo
      ancho; rechazo `1–08`); tope 2000; producto cartesiano
      + `composeBinCode` — tests unitarios de expansión
- [x] 2.2 Action `GenerateStoreBins`: preview sin insertar;
      persist reexpande; choque withTrashed aborta todo;
      alta Active; lock store — Feature preview, tanda
      libre, un código ocupado
- [x] 2.3 FormRequests preview/generate; rutas D2 antes de
      `{bin}`; Policy `create` de la zona — verificar
      `route:list --path=stocks` y `AdminUriPrefixTest`
- [x] 2.4 R-TEN-05 + 403 sin `stores.update` + V-21 módulo
      off en preview/generate — verde
- [x] 2.5 Auditable en huecos generados — verificar
      `created_by`

## 3. Generador — frontend

- [x] 3.1 CTA Generar en `ViewActionBar` de la página de
      huecos, junto a Añadir — Feature Inertia CTA arriba
- [x] 3.2 Diálogo: desde–hasta por segmento; Previsualizar
      recuento + muestra; Confirmar persiste; choque/tope
      visibles; i18n es/en/ca — Feature recorrido
- [x] 3.3 Tras generar, ServerTable se refresca in situ
      (R-FE-10); Añadir hueco sigue igual — verificar

## 4. Vinculaciones (playbook §6 — sí)

- [x] 4.1 V-07 Policy `StoreBin::create` + `stores.update`
      (sin permisos nuevos) — cubierto en 2.4
- [x] 4.2 V-20 Auditable create generado — cubierto en 2.5
- [x] 4.3 V-21 Feature plantilla §13 en rutas generate —
      cubierto en 2.4
- [x] 4.4 R-TEN-05 generate HTTP — cubierto en 2.4

## 5. Cierre calidad

- [x] 5.1 Pint dirty + PHPStan + tests del change (Bin +
      generate) en verde; sin wipe BD local
- [x] 5.2 NonGoals: sin saltar existentes, sin ampliar,
      sin canvas, sin stock, sin Functionality nueva;
      alta a mano intacta

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D5:
  tope 2000).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
