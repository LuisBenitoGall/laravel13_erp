Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-09-commercial-link-worksites
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (cobertura Inertia props duales) + **LOW** opcional
  (CTA/row actions granulares). No reabran diseño.
Contrato: `openspec/changes/c2026-12-09-commercial-link-worksites/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(spec/D2: create abierto en tutelada; lifecycle solo tutora|propia;
props `can.create_worksites` / `can.manage_worksites`).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Tab Centros de coste OK: `company_id` = contraparte, create abierto en
tutelada (Active forzado), lifecycle tutora|propia, Index sesión sin CC
de tutelada, modal MVP, Admin.md, suite 8/8.

Hallazgos del 25:

1. **LOW (obligatorio)** — Design Risks / D2: props duales
   `can.create_worksites` vs `can.manage_worksites`. El Pest Inertia de
   Edit solo aserta tutora (ambas true). Falta el caso no-tutor:
   `create_worksites=true` y `manage_worksites=false`. La matriz HTTP
   (create OK + lifecycle 403) ya está; falta anclar las props Edit.
2. **LOW (opcional)** — `allowsManageWorksites` = OR de
   `worksites.update|delete` y el panel muestra toggle/edit/delete
   juntos (mismo patrón que workplaces).

## Qué hacer

### 1. Pest Inertia props asimétricas (LOW — obligatorio)

En `tests/Feature/Admin/CommercialLinkWorksitesTest.php`:

- Actor **no tutora** (contraparte tutelada por otra company; ACME con
  CP + `customers.update` + `worksites.view|create|update|delete`) abre
  Edit del vínculo.
- `assertInertia`: `can.create_worksites` === true,
  `can.manage_worksites` === false.
- Mantener el caso tutora ya existente (ambas true).
- No hace falta duplicar mutaciones HTTP (ya cubiertas).

### 2. CTA/row actions granulares (LOW — opcional)

Si es trivial: props `can.update_worksite` / `can.delete_worksite` (o
equivalente) y condicionar toggle+edit vs delete por separado en
`CommercialLinkWorksitesPanel`. Si no es trivial en este apply:
**omitir** y dejar nota en el gate (igual que workplaces).

No cambiar D2 ni FormRequests salvo que la granularidad lo exija de
forma mínima y alineada al contrato.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkWorksitesTest.php
```

Pint dirty + PHPStan en tocados PHP (si los hay).

## Fuera de alcance

- Pricing / rates / locations desde el tab CP.
- Cambiar Index global `/admin/companies/worksites`.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [ ] Pest Edit no-tutor: `create_worksites=true`,
      `manage_worksites=false`; tutora sigue ambas true.
- [ ] (Opcional) UI granular update/delete — o nota de omisión.
- [ ] Suite CommercialLinkWorksites verde; OpenSpec sin reescritura;
      sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
