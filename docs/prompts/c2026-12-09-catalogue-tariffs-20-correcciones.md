Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-catalogue-tariffs
Origen: informe 25-architecture-review (**RETURN TO IMPLEMENTATION**).
Corrección **HIGH** (Feature V-21 acceso tenant) + **LOW** (orden
  menú; filtro estado Index). **Aplicar con el máximo rigor:** no
  acortar el gate V-21, no omitir escenarios del patrón sibling, no
  dar por cubierto el DoD con solo middleware o con el 403 de
  `TariffTest`.
Contrato: `openspec/changes/c2026-12-09-catalogue-tariffs/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(Catalog.md V-21 = sí; design D5 R-TEN-05; catalogue-module menú).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Maestro Tariff OK en espíritu: migración, CRUD, `discount_rate`, slug
auto/inmutable, Policy, menú Tarifas, glossary/Catalog/module-map,
`TariffTest` 7/7 (CRUD + R-TEN-05 + 403 sin permiso + menú con/sin
`tariffs.view`).

El 25 **devolvió** el change porque falta el Feature V-21 de acceso
tenant para rutas `products.tariffs.*`, obligatorio cuando la ficha
del módulo marca V-21 = sí y hay rutas HTTP bajo `module:products`.
Patrón canónico en el repo: `TagsModuleAccessTest`,
`FamiliesModuleAccessTest`, `CategoriesModuleAccessTest`,
`ProductPatternsModuleAccessTest`.

## Rigor (no negociable)

1. **No inventar un test mínimo.** Replicar la **matriz completa** del
   sibling (p. ej. Tags): seeder/permisos si el patrón lo trae; menú
   href si aplica; **cuatro** bloques V-21:
   - bloquea si `products` **no autorizado** para la company;
   - bloquea si Module `products` está **Inactive** (catálogo global);
   - niega sin permiso de Functionality (`tariffs.view` /
     `tariffs.create` según ruta);
   - **permite** con capas OK + permiso.
2. **No sustituir V-21** por el test ya existente «403 sin permiso de
   tariffs» de `TariffTest` (ese es permiso Spatie con módulo on).
3. **Dataset de rutas** mínimo alineado a Tags: al menos `index`,
   `table`, `create` (mismos criterios de permiso que el sibling).
4. Usar helpers de `CatalogTesting.php` (`ensureTariffsCatalog`,
   `actingTariffsUser`, `tariffsPermissions`) y las mismas Actions/
   seeders que Tags (`RevokeModuleAuthorizationForCompany`,
   `AdminCatalogSeeder` / sync manager si el sibling los usa).
5. Tras implementar: suite **TariffTest + TariffsModuleAccessTest**
   verde; Pint dirty; PHPStan en PHP tocado.
6. Sin ampliar alcance (sin asignación CP/CC, sin motor F1–F4).

## Qué hacer

### 1. Feature V-21 `TariffsModuleAccessTest` (HIGH — obligatorio)

Crear `tests/Feature/Catalog/TariffsModuleAccessTest.php` copiando la
estructura de `tests/Feature/Catalog/TagsModuleAccessTest.php` y
adaptando a `tariffs` / `products.tariffs.*` / `tariffsPermissions()`.

Obligatorio incluir (nombres orientativos; el contenido manda):

- Seeder registra `tariffs` bajo `products` con permisos `tariffs.*`
  (si Tags lo hace para tags).
- Menú Catálogo incluye Tarifas con href `/products/tariffs` (o el
  href que use el shell; coherente con Tags → `/products/tags`).
- Dataset rutas + los **cuatro** escenarios V-21 listados arriba.

Verificar a mano que Inactive global y “no autorizado” fallan aunque
el user tenga `tariffs.*` Spatie.

### 2. Orden menú Etiquetas → Tarifas → patrones (LOW — obligatorio)

En `TariffTest` (o en el ModuleAccess si ya seedéa menú): asertar
orden de slugs en el grupo `products`: `tags` antes de `tariffs` y
`tariffs` antes de `product-patterns` (cuando el actor tiene los tres
`.view`). No basta con `toContain('tariffs')`.

### 3. Filtro estado en Index (LOW — obligatorio si trivial)

En `resources/js/Pages/Catalog/Tariffs/Index.tsx`, columna `status`:
añadir `headerFilterKind: 'select'` con active/inactive (mismo patrón
que otros Index Catalog, p. ej. Families/Tags). Si el sibling usa
`headerFilterValues` con `t('activo')`/`t('inactivo')`, igual.

## Verificación

```text
php artisan test --compact tests/Feature/Catalog/TariffTest.php tests/Feature/Catalog/TariffsModuleAccessTest.php
```

Pint dirty + PHPStan en tocados PHP.

## Fuera de alcance

- Asignación Tariff→CP / Worksite / exclusiones de producto.
- Cambiar motor pricing F1–F4 o rates embebidos en CP.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Existe `TariffsModuleAccessTest` con matriz V-21 completa
      (no autorizado, Inactive, sin permiso, OK) + dataset rutas.
- [ ] No se confunde con el 403 Spatie de `TariffTest`.
- [ ] Menú: orden tags → tariffs → product-patterns asertado.
- [ ] Index: filtro select de estado (o nota si el sibling Index no
      lo tiene y se omite por parity — documentar en gate).
- [ ] Suites Tariff + TariffsModuleAccess verdes; OpenSpec sin
      reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
estricta del V-21) → 30-testing.
