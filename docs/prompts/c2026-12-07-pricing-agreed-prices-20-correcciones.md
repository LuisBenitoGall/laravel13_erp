Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-07-pricing-agreed-prices
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (obligatoria) + LOW. No reabran diseño.
Contrato: `openspec/changes/c2026-12-07-pricing-agreed-prices/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Rigor (no negociable)

- Aplica el fix **completo**: código + test de regresión que falle
  antes y pase después. No “dejar documentado” ni TODO.
- No uses `withoutGlobalScopes()` a ciegas otra vez: quita SoftDeletes.
- Verifica con Pest el camino **delete → recreate** del mismo alcance
  (`worksite_id` null **y** con obra).
- Suite filtrada verde + Pint dirty + PHPStan en tocados.
- Sin alcance extra (UI, F4, índices generated, etc.).

## Contexto

Fase 3 OK en lo esencial: `customer_product_prices`, Actions C/U/D,
`LookupCustomerProductPrice`, R-TEN-05 vía scope `current_provider`,
sin UI, docs F3, suite 24/24.

Queda un **MEDIUM** que rompe softDeletes + “pactado activo”:

En `AssertCustomerProductPriceScope::scopeIsUnique`:

```php
CustomerProductPrice::query()
    ->withoutGlobalScopes()  // ← también elimina SoftDeletingScope
    ->where(...)
```

Tras `DeleteCustomerProductPrice` (soft delete), recrear el mismo
`(customer_provider_id, product_id, worksite_id)` falla con
`precio_pactado_duplicado`. Spec: como máximo un pactado **activo**;
soft-deleted no debe bloquear.

LOW: `scopeForCurrentProvider` duplica el global scope (opcional).

## Qué hacer (MEDIUM — obligatorio)

### 1. Unique solo sobre filas no borradas

Archivo: `app/Domains/Admin/Support/AssertCustomerProductPriceScope.php`

En `scopeIsUnique` (y en **cualquier** otra query del mismo support
que deba ver solo activos del tenant):

**Preferido:**

```php
CustomerProductPrice::query()
    ->withoutGlobalScope('current_provider')
    // SoftDeletes sigue activo
    ->where('customer_provider_id', ...)
    ...
```

**Aceptable:** `withoutGlobalScopes()` **más**
`->whereNull('deleted_at')` explícito (o `withoutTrashed()`).

Requisitos:

- Soft-deleted **no** cuenta para unicidad.
- Filas activas del mismo alcance **sí** rechazan duplicado.
- Update con `ignoreId` sigue ignorando la fila que se edita.
- Tenant: no hace falta el global scope aquí si ya filtráis por
  `customer_provider_id` del CP validado; no abras agujeros R-TEN-05
  en Create/Update/Delete (los Assert de tenant se mantienen).

Revisa el resto de `AssertCustomerProductPriceScope` y Actions: si
algún `withoutGlobalScopes()` en este change vuelve a incluir
trashed por error en un check de “activo”, corrígelo igual.

### 2. Test de regresión (obligatorio)

En `tests/Feature/Admin/CustomerProductPriceTest.php`:

1. Crear pactado nivel cliente (`worksite_id` null) → soft-delete →
   **recreate mismo alcance** → OK (nuevo id / precio nuevo).
2. Crear pactado con obra → soft-delete → recreate misma obra → OK.
3. Sin delete: segundo create del mismo alcance → sigue
   `ValidationException` / duplicado.
4. Tras recreate, `LookupCustomerProductPrice` ve la fila nueva (no la
   trashed).

El test debe **demostrar** el bug si se revierte el fix (red→green).

## Qué hacer (LOW — opcional, solo si cabe limpio)

### 3. Deduplicar `scopeForCurrentProvider`

Si el global scope `current_provider` ya hace lo mismo, o bien:

- documentáis en PHPDoc que el named scope es alias explícito para
  callers, **o**
- hacéis que `scopeForCurrentProvider` delegue sin duplicar lógica.

No borréis el named scope si el design/tasks lo piden como API; solo
evitar dos bloques idénticos sin comentario.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CustomerProductPriceTest.php tests/Feature/Admin/WorksiteTest.php tests/Feature/Admin/CustomerProviderTest.php
```

Pint dirty PHP. PHPStan en tocados.

**Prohibido** en esta corrección: `migrate:fresh` / wipe de BD local.
Solo tests Pest (RefreshDatabase).

## Fuera de alcance

- UI CRUD pactados, Functionality, menú.
- Fase 4 motor / Fase 5 pedido.
- Generated column / unique parcial MySQL (sigue Action-only OK).
- Cambiar F1/F2 helpers ni ProductPrice Capa 0.
- Reabrir design / archive / E2E 40.

## Gate de salida

- [ ] `scopeIsUnique` ignora soft-deleted; duplicados activos siguen
      rechazados.
- [ ] Pest: delete → recreate (null y con obra) verde; duplicado sin
      delete sigue fallando; lookup ve la nueva fila.
- [ ] Suite F1+F2+F3 filtrada verde; Pint + PHPStan OK.
- [ ] Sin tocar artefactos OpenSpec ni archive.
- [ ] Sin `migrate:fresh` ni comandos destructivos de BD.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría con
el mismo rigor) → 30-testing.
