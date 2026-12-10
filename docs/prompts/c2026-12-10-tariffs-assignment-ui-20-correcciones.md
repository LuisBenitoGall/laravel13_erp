Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-10-tariffs-assignment-ui
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Prioridad: **eliminar deuda técnica** (columna/PHP no contratados +
  duplicación panel/modal). Luego asserts fuente (LOW).
Contrato: `openspec/changes/c2026-12-10-tariffs-assignment-ui/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D2: rowAction → modal; D4/Migration Plan: solo front + i18n,
reusar APIs; Risks: extraer hooks/helpers compartidos).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

UI del change OK en espíritu: Star/Trash2+ConfirmDialog en
`CustomerTariffsPanel`; tarifas fuera del drill-down Direcciones;
`WorksiteTariffsDialog` desde rowAction `BadgePercent`; i18n.
El 25 **aprobó con observaciones**.

Deuda / hallazgos a cerrar:

1. **Deuda (obligatorio)** — Columna `assigned_tariffs` en la lista
   de CC (`CommercialLinkWorksitesPanel`) + serialización PHP
   (`WorksiteResource`, eager `providerTariffs.tariff` en
   `CommercialLinkWorksiteController::listWorksites`) **no están
   en brief/design/spec**. El design pedía solo front + i18n y
   rowAction → modal. Es alcance inventado + acoplamiento lista↔pool.
2. **Deuda (obligatorio)** — Duplicación de mutaciones/refresh entre
   `WorksiteTariffsPanel` y `WorksiteTariffsDialog` (getJson,
   assign/setDefault/detach, estado assigned/options). Design Risks
   ya pedía «extraer hooks/helpers compartidos».
3. **LOW (obligatorio)** — Task 3.1: falta assert Pest de presencia
   de `Star`/`ConfirmDialog` / `WorksiteTariffsDialog` en fuentes.

## Qué hacer

### 1. Quitar columna resumen y PHP asociado (deuda — obligatorio)

**Front**

- `CommercialLinkWorksitesPanel.tsx`: eliminar la columna
  `assigned_tariffs` (el `cols.push` bajo `if (showTariffs)`).
  Mantener el rowAction Tarifas (`BadgePercent`) y
  `actionsColumnSlots` coherentes.
- `resources/js/types/admin.d.ts`: quitar
  `assigned_tariffs?: string | null` de `WorksiteRow` **solo si**
  no lo usa nada más tras el revert. No tocar
  `assigned_tariffs` del Edit cliente/Worksite (pool props = arrays
  de filas; distinto).

**PHP (volver al plan «solo front»)**

- `WorksiteResource`: eliminar el bloque `assigned_tariffs` /
  `when(relationLoaded('providerTariffs'), …)`.
- `CommercialLinkWorksiteController::listWorksites`: quitar
  `->with(['providerTariffs.tariff'])` si solo existía para esa
  columna.
- **No** borrar la relación `Worksite::providerTariffs()` (sigue
  siendo dominio del pool CC×provider).

Verificar: lista CC del Edit cliente sigue abriendo el modal; sin
columna de nombres de tarifas; table JSON sin campo resumen.

### 2. Extraer lógica compartida panel/modal (deuda — obligatorio)

Objetivo: una sola fuente para payload + mutaciones del pool
CC×provider en front.

- Crear helper/hook (p. ej.
  `resources/js/Pages/Admin/Worksites/hooks/useWorksiteTariffPool.ts`
  o `…/lib/worksiteTariffPool.ts`) que encapsule:
  - tipo Payload (`assigned_tariffs` / `tariff_options`);
  - `refresh` vía `getJson(baseUrl)`;
  - `assign` (POST), `setDefault` (PUT), `detach` (DELETE) con
    toast de error y callback `onSuccess` → refresh;
  - estado `assigned` / `options` / `pendingDelete` si encaja sin
    forzar UI.
- `WorksiteTariffsPanel` y `WorksiteTariffsDialog` **consumen** ese
  hook/helper. Mantener divergencia UI deliberada:
  - Panel Edit Worksite: Star + Trash2 (lista).
  - Modal circuito cliente: badge Por defecto + botón texto
    «Marcar por defecto» + Trash2 (tabla HTML).
- No fusionar el modal dentro del drill-down Direcciones.
- No cambiar endpoints ni Actions PHP.

### 3. Asserts fuente (LOW — obligatorio)

En un Feature existente (p. ej. ampliar el caso
`Providers sin showTariffs` de `WorksiteProviderTariffTest` o
`CustomerProviderTariffTest`):

```php
File::get(resource_path('js/Pages/Admin/Customers/components/CustomerTariffsPanel.tsx'))
// contiene ConfirmDialog, Star, Trash2; no botones de fila con
// label visible tipo t('quitar') / t('marcar_por_defecto') como
 children de Button (title= OK).

File::get(.../WorksiteTariffsDialog.tsx')
// contiene ConfirmDialog, marcar_por_defecto, <table

File::get(.../CommercialLinkWorksitesTab.tsx')
// contiene WorksiteTariffsDialog; NO contiene WorksiteTariffsPanel
```

Ajustar asserts con sentido (no fragilidad absurda).

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteProviderTariffTest.php tests/Feature/Admin/CustomerProviderTariffTest.php
```

Si toca PHP: Pint dirty + PHPStan en tocados.  
Front: sin errores TS evidentes en ficheros tocados.

## Fuera de alcance

- BD, pivotes, resolve, authz de negocio.
- Pulir tab Tarifas CP más allá de lo ya hecho.
- Reabrir design/specs; archive; E2E 40.
- `migrate:fresh` / wipe BD local.
- Volver a meter tarifas en drill-down Direcciones.

## Gate de salida

- [ ] Lista CC **sin** columna `assigned_tariffs`; Resource sin
      resumen string; table commercial-link sin eager solo-para-
      columna.
- [ ] Hook/helper compartido; Panel y Dialog sin copiar a mano
      refresh/assign/setDefault/detach.
- [ ] Pest fuente: CustomerTariffsPanel (Star/ConfirmDialog),
      WorksiteTariffsDialog (tabla+confirm), Tab sin
      WorksiteTariffsPanel en Direcciones.
- [ ] Suites tariff verdes; OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
