Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-10-commercial-link-worksite-tariffs
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (Pest camino commercial-link sobre CC de
  contraparte) + **LOW** (pools duales ACME/PROVEX; module-map).
  No reabran diseño.
Contrato: `openspec/changes/c2026-12-10-commercial-link-worksite-tariffs/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D3: UI Edit Worksite + embed circuito cliente; authz dueño **o**
commercial-link manage; `provider_id` = CurrentCompany).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Pool CC×provider OK: pivote `worksite_provider_tariffs`, Actions
sin sync `pricing_mode`, R-TEN-07 en FormRequest, cascada resolve
CC→CP→PVP, tab Tarifas en `Worksites/Edit`, embed `showTariffs` en
Edit cliente, docs Admin/Catalog/glossary, suite assignment +
resolve en verde. El 25 **aprobó con observaciones**.

Hallazgos:

1. **MEDIUM (obligatorio)** — D3 marca el camino commercial-link
   (CC con `company_id` = contraparte) como imprescindible.
   `WorksiteTariffAuthorization` lo implementa, pero
   `WorksiteProviderTariffTest` solo muta CC propio con
   `worksites.update`. Sin Feature HTTP del happy-path sobre CC
   tutelado/contraparte.
2. **LOW (obligatorio si trivial)** — sin assert de dos providers
   con pools/defaults independientes sobre el mismo worksite
   (escenario ACME/PROVEX).
3. **LOW (opcional)** — `docs/standards/module-map.md` no lista
   `WorksiteProviderTariff` (Admin.md/glossary sí).

## Qué hacer

### 1. Pest commercial-link sobre CC de contraparte (MEDIUM — obligatorio)

Ampliar `tests/Feature/Admin/WorksiteProviderTariffTest.php` (o
añadir caso en el mismo fichero). Patrón de setup: sibling
`CommercialLinkWorksitesTest` /
`CommercialLinkWorksiteLocationsTest` (CreateTutoredCompany + CP
`provider_id` = sesión, `customer_id` = tutelada; Worksite con
`company_id` = tutelada).

Actor: provider de sesión con permisos que habiliten
`CommercialLinkCounterpart::forCustomer(...)->allowsManageWorksites`
(mismo criterio que el sibling tutora: p. ej. `customers.update` +
`companies.access`; **sin** depender de `worksites.update` sobre el
CC ajeno — la Policy del maestro no aplica).

Obligatorio:

- `POST admin.worksites.tariffs.store` con `tariff_id` Active del
  provider → redirect/OK; fila con `worksite_id` = CC contraparte,
  `provider_id` = sesión, `is_default` true si es la primera.
- Al menos una mutación más: `PUT` set default **o** `DELETE`
  detach (o `GET` index JSON con assigned/options) sobre ese mismo
  CC.
- Negativo breve: actor **sin** manage commercial-link (p. ej.
  no-tutor del sibling) → `403` al store sobre ese CC.

No cambiar `WorksiteTariffAuthorization` salvo bug real descubierto
al escribir el test.

### 2. Pools duales mismo worksite (LOW — obligatorio si trivial)

En el mismo Feature (Actions o HTTP):

- Provider A asigna tarifa A al worksite W (default).
- Cambiar sesión a provider B; asignar tarifa B al **mismo** W.
- Assert: dos filas (sin global scope / `withoutGlobalScopes` o
  consultas por `provider_id`); cada par tiene su default; el pool
  de A no se altera al mutar el de B.

Si el harness de cambio de sesión es engorroso: dos llamadas Action
con `actingWithCompany` / `CurrentCompany` por turno bastan.

### 3. module-map (LOW — opcional)

Si se toca docs: en la fila Admin de
`docs/standards/module-map.md`, añadir `WorksiteProviderTariff` junto
a `CustomerProviderTariff` / Worksite. Si no: **omitir** y nota en
el gate.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteProviderTariffTest.php tests/Feature/Admin/ResolveStartingSalePriceTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado (si los hay).

## Fuera de alcance (de este apply Pest/docs)

- Override pedido, márgenes.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.
- Cambiar authz salvo bug demostrado por el nuevo Pest.
- **UI** (sacar tarifas del drill-down Direcciones; modal desde
  acciones; pulido panel cliente) → brief dedicado abajo.

## Gate de salida

- [ ] Pest: happy-path store (+ update/destroy o index) sobre CC
      contraparte vía commercial-link; 403 sin manage.
- [ ] (Si trivial) Pest: dos providers, pools independientes en el
      mismo worksite.
- [ ] (Opcional) module-map actualizado — o nota de omisión.
- [ ] Suites WorksiteProviderTariff + ResolveStartingSalePrice
      verdes; OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.

---

## Pendiente — UI tarifas CC + cliente → brief dedicado

Explore 2026-12-10 (Luis): tarifas CC **no** van con Direcciones;
acción en fila de la lista CC → modal. Pulido tab Tarifas cliente
también pendiente.

Brief: `docs/prompts/c2026-12-10-tariffs-assignment-ui.md`
