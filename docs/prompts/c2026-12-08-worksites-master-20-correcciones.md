Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-08-worksites-master
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (docs / glosario). No reabran diseño.
Contrato: `openspec/changes/c2026-12-08-worksites-master/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs (sync «Obras» →
«Centros de coste» en OpenSpec = sesión **10-architecture**, no este
prompt).
No archives. E2E N/A.

## Contexto

Maestro Worksite Company-owned OK: esquema, CRUD
`/admin/companies/worksites`, menú tras workplaces, nested F2 retirado,
pricing F1/F3/F4 sin rates en obra, suite filtrada 36/36.

Quedan observaciones LOW del 25 (solo docs / DX):

1. **Glosario** — fila Worksite ya dice label «Centros de coste», pero
   § «Reglas del glosario» sigue ilustrando UI/claves con «Obra» /
   `obra`.
2. OpenSpec proposal/design/spec aún titulan «Menú Obras…» → **fuera
   de este prompt** (10).
3. Cancel hardcode `/admin/companies/worksites` → **no tocar**: es el
   mismo patrón que `WorkplaceForm` y otros forms Admin.
4. Doble migración create F2 + realign → **no tocar** (histórico
   Laravel; realign ya redefine el esquema).

## Qué hacer (LOW)

### 1. Alinear ejemplos del glosario a «Centros de coste»

Archivo: `docs/standards/glossary.md`

En **Reglas del glosario**:

- Regla 1 (claves i18n): sustituir el ejemplo `obra` por
  `centros_de_coste` (u otro ejemplo vigente) junto a `efecto`,
  `nombre`. Dejar claro que el **código** sigue siendo `Worksite` /
  `worksites` (sin clase `Obra`).
- Regla 2 (UI): sustituir el ejemplo «el usuario ve "Obra"» por
  «Centros de coste» (o «Centro de coste» en singular si encaja el
  tono de la frase), manteniendo Efecto/Remesa u otros ejemplos.

Opcional y preferible (mismo fichero, sin reescritura larga):

- En la fila **Centro de trabajo**, el «≠ Obra (`Worksite`)» puede
  pasar a «≠ Centro de coste (`Worksite`)».
- En la fila **Precio pactado**, «obra opcional» → «centro de coste
  opcional» (o «Worksite opcional») para no contradecir el label UI.

No cambies el identificador de código (`Worksite`, `worksites`) ni la
columna «Continuar v1» / alias históricos donde documentéis
continuidad con v1.

### 2. Comprobar Admin.md / Catalog.md (solo si quedó «Obras» de menú)

Si en `docs/modules/Admin.md` o `Catalog.md` queda algún label de
menú/UI como «Obras» para esta Functionality (no el código
`Worksite`), alinear a «Centros de coste». No reabrir el roadmap de
pricing ni inventar tarifa-por-CC.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteTest.php
```

(El test de menú ya asserta `__('centros_de_coste')`; no debería
romperse.)

Sin cambios PHP esperados → Pint/PHPStan solo si tocáis PHP (no
hace falta).

## Fuera de alcance

- Reescribir proposal/design/specs OpenSpec («Obras» → label).
- Cambiar cancel del form / migraciones históricas.
- Unicidad `billing_center`, pivote tarifa-CC, tutela, engorde obra.
- Archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Glosario § reglas ilustra UI/claves con Centros de coste /
      `centros_de_coste`, sin contradecir la fila Worksite.
- [ ] (Opcional) Filas Centro de trabajo / Precio pactado coherentes
      con el label.
- [ ] `WorksiteTest` verde; sin tocar artefactos OpenSpec ni archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
rápida) → 30-testing.
