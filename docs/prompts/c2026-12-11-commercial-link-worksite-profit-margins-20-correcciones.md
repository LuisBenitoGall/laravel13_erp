Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-11-commercial-link-worksite-profit-margins
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (Pest camino commercial-link sobre CC de
  contraparte) + **LOW** (pools duales ACME/PROVEX; copy i18n
  duplicado; comentario ProfitMargin; relación Worksite).
  No reabran diseño.
Contrato: `openspec/changes/c2026-12-11-commercial-link-worksite-profit-margins/`
Si este prompt y los artefactos chocan, **mandan los artefactos**
(D3: UI solo circuito Edit cliente; authz dueño **o**
commercial-link manage; `provider_id` = CurrentCompany; gating
Acciones por `pricing_mode`; sin pestaña Márgenes en
`Worksites/Edit`).
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Pool CC×provider OK: pivote `worksite_provider_profit_margins`,
Actions sin sync `pricing_mode`, R-TEN-07 en FormRequest, cascada
resolve margin CC→CP→PVP (`source` worksite), gating Acciones
(`none` oculto / `discount` tarifas / `margin` márgenes), modal
Select + tabla + Marcar por defecto + Trash2/ConfirmDialog, sin
pestaña en `Worksites/Edit`, docs Admin/Catalog/glossary/module-map,
suite assignment + resolve en verde. El 25 **aprobó con
observaciones**.

Hallazgos:

1. **MEDIUM (obligatorio)** — D3/spec marcan el camino
   commercial-link (CC con `company_id` = contraparte) como
   imprescindible. `WorksiteTariffAuthorization` lo implementa y el
   controller de márgenes lo reutiliza, pero
   `WorksiteProviderProfitMarginTest` solo muta CC propio con
   `worksites.update`. Sin Feature HTTP del happy-path sobre CC
   tutelado/contraparte. Espejo ya corregido en
   `WorksiteProviderTariffTest` (tutor / no-tutor).
2. **LOW (obligatorio si trivial)** — sin assert de dos providers
   con pools/defaults independientes sobre el mismo worksite
   (escenario spec «Pools distintos por proveedor»). El sibling
   tarifas ya lo cubre.
3. **LOW (obligatorio si trivial)** — i18n
   `margen_beneficio_ya_asignado` dice «al cliente»; la clave la
   usan **también** `AssignCustomerProviderProfitMargin` y
   `AssignWorksiteProviderProfitMargin`. No reescribir el copy del
   pool CP hacia «centro de coste».
4. **LOW (obligatorio si trivial)** — comentario de
   `ProfitMargin` sigue «asignación CP/CC = futuro»; Catalog/Admin
   ya marcan CC×margen hecho.
5. **LOW (obligatorio si trivial)** — `Worksite` declara
   `providerTariffs()` y no la inversa de márgenes.

## Qué hacer

### 1. Pest commercial-link sobre CC de contraparte (MEDIUM — obligatorio)

Ampliar `tests/Feature/Admin/WorksiteProviderProfitMarginTest.php`.
Patrón de setup: sibling
`tests/Feature/Admin/WorksiteProviderTariffTest.php` casos
«tutor muta pool sobre CC de tutelada…» y «no-tutor no muta…»
(`CreateTutoredCompany` + CP `provider_id` = sesión,
`customer_id` = tutelada; Worksite con `company_id` = tutelada).

Actor: provider de sesión con permisos que habiliten
`CommercialLinkCounterpart::forCustomer(...)->allowsManageWorksites`
(mismo criterio que el sibling tarifas: p. ej. `customers.update` +
`companies.access` + `worksites.update` como permiso Spatie de
circuito; la Policy del maestro **no** aplica al CC ajeno).

Obligatorio:

- `POST admin.worksites.profit-margins.store` con
  `profit_margin_id` Active del provider → redirect/OK; fila con
  `worksite_id` = CC contraparte, `provider_id` = sesión,
  `is_default` true si es la primera. Leer la fila con
  `withoutGlobalScopes()` si el harness lo exige.
- Al menos una mutación más: `PUT` set default **o** `DELETE`
  detach **o** `GET` index JSON (`assigned_profit_margins` /
  `profit_margin_options`) sobre ese mismo CC.
- Negativo breve: actor **sin** manage commercial-link (no-tutor
  del sibling: tutelada de **otra** tutora + CP de sesión) → `403`
  al store sobre ese CC.

No cambiar `WorksiteTariffAuthorization` ni el controller salvo bug
real descubierto al escribir el test.

### 2. Pools duales mismo worksite (LOW — obligatorio si trivial)

En el mismo Feature (Actions; harness `withCurrentCompany` como el
sibling tarifas):

- Provider A asigna margen A al worksite W (default) y un segundo
  margen extra A.
- Cambiar sesión a provider B; asignar margen B al **mismo** W.
- Assert: tres filas `withoutGlobalScopes()`; A tiene 2 y B tiene 1;
  cada par tiene exactamente un `is_default`; el pool de A no se
  altera al mutar el de B.

### 3. Copy i18n duplicado (LOW — obligatorio si trivial)

Clave compartida `margen_beneficio_ya_asignado` en
`lang/es.json`, `lang/en.json`, `lang/ca.json`.

- Dejar un mensaje **neutro** válido en CP y en CC (p. ej. es:
  «Este margen ya está asignado.»; en/ca equivalentes).
- **Prohibido** dejar el copy solo «al cliente» o solo «al centro
  de coste».
- No hace falta clave nueva salvo que el neutro no encaje; si se
  parte la clave, el pool CP conserva un mensaje de cliente y el
  CC usa el de obra — sin cambiar validación ni Actions más allá
  del `__()` .

### 4. Comentario ProfitMargin (LOW — obligatorio si trivial)

En `app/Domains/Catalog/Models/ProfitMargin.php`, actualizar el
docblock: asignación N+default a CP y a CC×provider = hecha. No
tocar el modelo Tariff ni otros maestros.

### 5. Relación Worksite (LOW — obligatorio si trivial)

En `app/Domains/Admin/Models/Worksite.php`, añadir
`providerProfitMargins(): HasMany` espejo de `providerTariffs()`
(`WorksiteProviderProfitMargin`). Import + PHPDoc. Sin UI nueva
ni eager load extra.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteProviderProfitMarginTest.php tests/Feature/Admin/ResolveStartingSalePriceTest.php
```

Pint dirty (`vendor/bin/pint --dirty --format agent`) + PHPStan en
PHP tocado (si los hay).

## Fuera de alcance (de este apply Pest/i18n/docs menores)

- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.
- Cambiar authz, cascada, gating UI o pestaña Worksites/Edit salvo
  bug demostrado por el nuevo Pest.
- Super Admin / `Gate::before` sobre `WorksitePolicy` (riesgo
  preexistente del gate de tarifas; no es hallazgo de este apply).
- Copy `tarifa_ya_asignada` del sibling tarifas.
- Override pedido, productos excluidos, UI proveedores.

## Gate de salida

- [ ] Pest: happy-path store (+ update/destroy o index) sobre CC
      contraparte vía commercial-link; 403 sin manage.
- [ ] Pest: dos providers, pools independientes en el mismo
      worksite.
- [ ] i18n es/en/ca: duplicado neutro (o claves CP/CC coherentes).
- [ ] Comentario ProfitMargin alineado; `Worksite::providerProfitMargins`.
- [ ] Suites WorksiteProviderProfitMargin + ResolveStartingSalePrice
      verdes; OpenSpec sin reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría)
→ 30-testing.
