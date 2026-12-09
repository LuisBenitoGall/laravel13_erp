Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-commercial-link-workplaces
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (authz lectura nested) + **LOW** (test toggle;
  UI granular opcional). No reabran diseño.
Contrato: `openspec/changes/c2026-12-09-commercial-link-workplaces/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(spec/D2: lectura = `.view` del circuito + `workplaces.view`).
No reescribas proposal.md, design.md ni specs (alinead el **código**
y `Admin.md` al contrato; no al revés).
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Tab Centros de trabajo OK en espíritu: company_id = contraparte, mutación
tutora|propia, Index sesión sin sedes tutelada, modal MVP, suite 8/8.

Hallazgos del 25:

1. **MEDIUM** — Spec + design D2: lectura nested
   `customers.view` / `providers.view` + `workplaces.view`.
   Impl actual: `allowsViewWorkplaces` → `allowsUpdate` (`.update`).
   `Admin.md` documentó update. Hay que **alinear código + Admin.md al
   contrato** (OpenSpec manda). El Edit de la ficha puede seguir
   exigiendo update (como hoy); el endpoint `*/workplaces/table` no.
2. **LOW** — No hay Pest del `PATCH …/status` nested.
3. **LOW (opcional)** — `can.manage_workplaces` = OR de
   create|update|delete y el panel muestra toggle/edit/delete juntos.

## Qué hacer

### 1. Lectura nested con `.view` del circuito (MEDIUM — obligatorio)

Archivo clave: `app/Domains/Admin/Support/CommercialLinkCounterpart.php`

- Añadir (o reutilizar) `allowsView` del circuito:
  - Clientes: `can('viewAny', $this->link)` → Spatie `customers.view`
    (o el equivalente Policy ya usado en Index).
  - Proveedores: `can('viewAnyAsCustomer', $this->link)` →
    `providers.view`.
- `allowsViewWorkplaces`: **circuito `.view` (viewAny / viewAnyAsCustomer)
  + `workplaces.view`**. Dejar de exigir `allowsUpdate` aquí.
- Mutaciones (`allowsManageWorkplaces`, FormRequests store/update/
  status/destroy): **sin cambio** — siguen `allowsUpdate` +
  tutora|propia + `workplaces.*` de la acción.
- Comentario PHPDoc / `CommercialLinkWorkplaceController`: actualizar
  “lectura = view + workplaces.view”.

`Admin.md` (fila Workplace / tab CP): cambiar “lectura circuito.update”
por “lectura circuito.view + workplaces.view”; mutación sigue update +
perímetro.

Tests (`CommercialLinkWorkplacesTest`):

- Table OK con `customers.view` (o `providers.view`) + `workplaces.view`
  **sin** `.update`.
- Table 403 con `.view` del circuito **sin** `workplaces.view`.
- Table 403 sin `.view` del circuito aunque tenga `workplaces.view`.
- Mantener 403 mutación / manage como están.

Nota: abrir Edit Inertia puede seguir pidiendo update; no hace falta
cambiar eso. Solo el JSON table (y la doc de lectura).

### 2. Pest del toggle status (LOW — obligatorio)

En `CommercialLinkWorkplacesTest`: tutor (o sesión=contraparte) hace
`PATCH …/workplaces/{id}/status` → 200 y status persistido; no-tutor /
tercero → 403. Mínimo un caso feliz + un 403.

### 3. CTA/row actions granulares (LOW — opcional)

Si es trivial: props `can.create_workplace` / `can.update_workplace` /
`can.delete_workplace` (o booleans derivados) y condicionar CTA Nuevo /
toggle+edit / delete por separado. Si no es trivial en este apply:
**omitir** y dejar nota en el gate.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkWorkplacesTest.php
```

Pint dirty + PHPStan en tocados PHP.

## Fuera de alcance

- Worksite/CC en ficha CP; mapa Workplace↔Delegaciones.
- Cambiar Index global `/admin/companies/workplaces`.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] `allowsViewWorkplaces` = circuito `.view` + `workplaces.view` (no
      update); mutaciones intactas.
- [ ] `Admin.md` lectura alineada a `.view`.
- [ ] Pest: table con view-only OK; 403 sin workplaces.view; toggle
      status OK + 403.
- [ ] (Opcional) UI granular create/update/delete — o nota de omisión.
- [ ] Suite CommercialLinkWorkplaces verde; OpenSpec sin reescritura;
      sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
