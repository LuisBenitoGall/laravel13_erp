Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-08-customers-providers-link
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (docs + comentario de intención en código). No reabran diseño.
Contrato: `openspec/changes/c2026-12-08-customers-providers-link/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Implementación del change OK: tutela, XOR Create, checkbox inverso, menú
Proveedores, R-TEN-05 dual, Edit General RO, suite
`CommercialLinkTest` + `CustomerProviderTest` verde (30/30).

Quedan observaciones LOW del 25 (no bloquean; no inventar alcance):

1. **PUT `admin.customers.update` (pricing F1) sigue vivo** mientras el
   Edit Inertia de este change solo muestra tab General RO (sin form
   de modalidad/rates). La spec solo exige *no UI* de pricing en Create
   / General («sin exigir»); el PUT F1 y `CustomerProviderTest` de
   pricing siguen siendo válidos. Hay que **dejarlo explícito** en docs
   (y un comentario breve en el controller) para que no se confunda con
   deuda accidental ni se «arregle» quitando el endpoint.
2. **Invariante «SaaS Active ⇒ `tutored_by_company_id` null»** no se
   fuerza fuera del flujo de este capability; `Company::isTutored()` ya
   trata cuenta Active como no tutelada. Emancipación/claim = backlog
   (ya listado). Aclarar en docs que el enforcement de limpieza del FK
   queda fuera de este change.

## Qué hacer (LOW)

### 1. Documentar el PUT pricing F1 retenido

Archivo principal: `docs/modules/Admin.md`

- En la fila **CustomerProvider (Clientes comerciales)** (bloque del
  change `c2026-12-08-customers-providers-link`): dejar claro que el
  Edit UI = solo General RO **y** que el endpoint
  `PUT admin.customers.update` (`UpdateCustomerProvider` / modalidad +
  rates) **sigue disponible** como API F1 hasta el change de «pricing
  en Edit»; no es un olvido del slice de vínculo.
- En **Backlog: tutela y vínculo comercial**, el bullet
  «Pricing (modalidad/descuentos/margen) en el tab General del Edit de
  cliente» debe mencionar que hoy el PUT F1 existe sin superficie UI
  en ese tab (reenganche UI = ese backlog).

Opcional y breve (si tocáis PHP): PHPDoc en
`CustomerProviderController::update` indicando «retenido F1; UI Edit
pricing = backlog».

**No** quitéis la ruta `update` del resource customers, **no**
borréis `UpdateCustomerProvider*` ni debilitéis
`CustomerProviderTest` de pricing.

### 2. Aclarar semántica SaaS + tutor

En la fila **Company tutelada (tutela)** de `Admin.md` (o el bullet de
emancipación del backlog):

- Tutelada operativa ⇔ `isTutored()` (tutor ≠ null **y** sin
  `company_accounts` Active).
- Este change **no** limpia `tutored_by_company_id` al activar cuenta
  SaaS; esa limpieza / claim / emancipación = backlog.
- El flujo `CreateTutoredCompany` **no** crea cuenta SaaS (sigue
  vigente).

No añadáis migraciones, observers ni gates nuevos para forzar el FK a
null.

### 3. Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkTest.php tests/Feature/Admin/CustomerProviderTest.php
```

Sin cambios de comportamiento esperados. Pint dirty + PHPStan solo si
tocáis PHP (PHPDoc).

## Fuera de alcance

- Quitar / except `customers.update`, mover pricing a otro endpoint.
- Emancipación, claim, notificaciones, listado tuteladas, edición
  identidad tutelada, CC en ficha, circuito b2c.
- Providers `update` HTTP (este slice no lo tiene; no lo inventéis).
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [x] `Admin.md` deja explícito: Edit UI General RO **+** PUT pricing
      F1 retenido hasta backlog «pricing en Edit».
- [x] Semántica `isTutored()` vs limpieza FK SaaS documentada como
      backlog (sin código nuevo de enforcement).
- [x] Suite CommercialLink + CustomerProvider verde; OpenSpec sin
      reescritura; sin archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
rápida) → 30-testing.
