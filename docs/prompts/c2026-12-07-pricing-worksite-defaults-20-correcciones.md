Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-07-pricing-worksite-defaults
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (docs + rastro mínimo en reset). No reabran diseño.
Contrato: `openspec/changes/c2026-12-07-pricing-worksite-defaults/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

Fase 2 OK: `worksites`, unset/herencia/sustitución,
`ResolveEffectiveCustomerPricing`, reset al cambiar `pricing_mode`,
CRUD nested, V-07/V-08, suite `WorksiteTest` + `CustomerProviderTest`
17/17.

Quedan observaciones de 25 (solo LOW):

1. **Docs** — en `Catalog.md` los invariantes siguen diciendo
   «cliente↔CC se pisan» sin nombrar unset→herencia (el bullet Fase 2
   sí lo explica; el delta pide «herencia/sustitución»).
2. **Reset** — `UpdateCustomerProvider` hace
   `Worksite::query()->update([...])` sin tocar `updated_by` /
   Auditable en las obras.

## Qué hacer (LOW)

### 1. Ajustar invariantes en `Catalog.md`

En `docs/modules/Catalog.md`, bloque **Invariantes** del backlog de
precios, sustituir la frase «cliente↔CC se pisan (no concatenan)» por
algo equivalente a:

- unset → hereda ficha cliente; con valores propios **sustituye** (no
  concatena);

Mantener el resto de invariantes (ficha≠documento, pactado, cascada,
sin margen nuevo en pedido, snapshot). No reescribas el roadmap F1–F5.

Opcional: si `Admin.md` fila Worksite/CustomerProvider ya lo deja
claro, no hace falta duplicar más allá de Catalog.

### 2. Rastro mínimo en el reset de Worksites

En `app/Domains/Admin/Actions/UpdateCustomerProvider.php`, dentro de
la TX al cambiar `pricing_mode`, al hacer el `update` masivo de
overrides:

- Incluir `updated_at` (now) y `updated_by` (= usuario autenticado si
  hay; si el Action no tiene Request, `auth()->id()` / patrón Auditable
  del proyecto).
- **No** hace falta `save()` modelo a modelo ni disparar eventos
  Auditable completos si el mass-update con `updated_by`/`updated_at`
  es el patrón mínimo del repo.
- Seguir poniendo `discount_rates` / `margin_rate` a `null` (D3).
- No ampliar a soft-delete ni touch de otros campos.

Si el proyecto ya tiene helper para “stamp updated_by en query”,
reutilízalo; si no, inline basta.

### 3. Test mínimo (opcional pero preferible)

En `tests/Feature/Admin/WorksiteTest.php` (caso de reset al cambiar
modalidad): tras el PUT del cliente, assert de que el Worksite quedó
unset **y** que `updated_by` (o al menos `updated_at`) se actualizó
respecto al valor previo.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteTest.php tests/Feature/Admin/CustomerProviderTest.php
```

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- Fase 3–5, pactado, motor pedido, ProductPrice.
- Menú raíz Obras (V-08 sigue no).
- Reabrir design / archive / E2E 40.
- Refactor grande del helper o UI.

## Gate de salida

- [ ] `Catalog.md` invariantes mencionan herencia unset + sustitución
      (no solo «se pisan»).
- [ ] Reset de Worksites deja rastro `updated_at`/`updated_by`.
- [ ] Suite Worksite + CustomerProvider verde; Pint + PHPStan OK.
- [ ] Sin tocar artefactos OpenSpec ni archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría) →
30-testing.
