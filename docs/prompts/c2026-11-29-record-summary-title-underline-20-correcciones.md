Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-11-29-record-summary-title-underline
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM**. No reabran diseño.
Contrato: `openspec/changes/c2026-11-29-record-summary-title-underline/`
(design **D1**: si no hay `titleParams.name` o viene vacío → título
plano **sin forzar marca**).
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

Subrayado de `name` vía `Trans` + `<name>` OK en el camino feliz
(`ShellRecordSummaryTest` 4/4; Roles/CompanyRoles montan
`RecordSummary`; i18n es/en/ca con marca).

Queda un MEDIUM: cuando `highlightName === false` (sin `name` o
`name === ''`), el fallback hace `t(titleKey, titleParams)` sobre
claves que **ya** incluyen `<name>…</name>`. Resultado visible:
tags literales en el `h2` (p. ej. «Edición del empleo
`<name></name>`»).

Riesgo concreto: `resources/js/Pages/HR/Employees/Edit.tsx` pasa
`titleParams={{ name: employee.user_name ?? '' }}`.

Hoy en `resources/js/Components/Records/RecordSummary.tsx`:

```tsx
{highlightName ? (
  <Trans i18nKey={titleKey} values={titleParams}
    components={{ name: <span className="underline underline-offset-2" /> }}
  />
) : (
  t(titleKey, titleParams)  // ← filtra tags literales
)}
```

## Qué hacer (MEDIUM)

### 1. Fallback D1 sin marcas literales

En `RecordSummary.tsx`, rama `!highlightName`:

- Emitir título **plano** (sin underline, sin tags `<name>` visibles).
- Patrón preferido (elige el mínimo que cumpla D1):

  **A (preferido):** post-procesar la cadena de `t(...)` strippeando
  solo las marcas del contrato, p. ej.
  `.replace(/<\/?name>/gi, '')`. No tocar otras etiquetas i18n si
  aparecieran en el futuro.

  **B (aceptable):** si `name` vacío/ausente, seguir usando `Trans`
  pero con `components.name` = fragmento/`span` **sin** `underline`
  (evita literales; el span vacío es OK). Documentar en 1 línea por
  qué no se strippea.

- No inventar claves i18n duplicadas «sin marca».
- No cambiar el camino `highlightName === true` (sigue `Trans` +
  `underline underline-offset-2`).
- No tocar tipografía/peso del `h2` ni Roles/docs más allá de lo
  necesario para el fallback.

### 2. Consumers (opcional, mismo PR)

Si al tocar el componente ves `name: … ?? ''` que fuerza el fallback
con string vacío (Employees), puedes pasar `undefined` / omitir
`name` cuando no hay valor — **solo** si no rompe tipos ni el camino
feliz. El fix canónico es el componente; no hace falta cazar todos
los `?? ''` si A/B ya cumplen D1.

### 3. Tests

En `tests/Feature/Shell/ShellRecordSummaryTest.php` (o extensión):

- Asegurar regresión del fallback: el source de `RecordSummary.tsx`
  demuestra que la rama sin highlight **no** deja `t(titleKey,
  titleParams)` a pelo sin strip/`Trans` seguro — p. ej. assert de
  `replace` / `<\/?name>` o del patrón B elegido.
- Mantener asserts actuales (`Trans`, `underline underline-offset-2`,
  `highlightName`, i18n `<name>{{name}}</name>`, Roles).

No hace falta Pest browser ni snapshot de DOM React.

## Verificación

```text
php artisan test --compact tests/Feature/Shell/ShellRecordSummaryTest.php
```

Pint dirty PHP si tocaste PHP (solo el test).

## Fuera de alcance

- Cambiar tipografía/peso más allá del subrayado ya cerrado.
- Rediseñar tabs / RecordEditLayout / breadcrumb.
- Nuevas claves i18n por locale «sin `<name>`».
- Archive / reabrir design.
- E2E 40.

## Gate de salida

- [ ] Fallback `!highlightName` = título plano sin tags literales
      (D1).
- [ ] Camino con `name` no vacío intacto (`Trans` + underline).
- [ ] `ShellRecordSummaryTest` verde (assert del fallback incluido).
- [ ] Pint OK si aplica.
- [ ] Volver a **25-architecture-review** (re-auditoría del MEDIUM).
