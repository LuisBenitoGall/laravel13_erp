Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-05-admin-units-default
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **MEDIUM** (+ LOW opcional). No reabran diseño.
Contrato: `openspec/changes/c2026-12-05-admin-units-default/`
(design **D5**: siempre una default; sin clear a cero; patrón Account
`DeleteAccount`).
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.

## Contexto

CTA + modal Select Active + columna Star + `PUT …/units/default` OK
(`UnitTest` / `SetDefaultUnitTest` verdes; set-default rechaza
Inactive/vacío/sin `units.update`).

Queda un MEDIUM: `DeleteUnit` permite soft-delete de la Unit con
`is_default=true`. Tras borrarla puede quedar **0** defaults →
`ProductSaleUnit::resolve` lanza si el producto no tiene preferida.
D5 exige «siempre una» y no hay endpoint clear; borrar la default es
un clear encubierto.

Patrón canónico en el repo — `DeleteAccount`:

```php
if ($account->is_default) {
    throw ValidationException::withMessages([
        'account' => __('cuenta_default_no_borrable'),
    ]);
}
```

Feature Account: `no permite borrar la cuenta default` (assert errors).

Hoy `app/Domains/Admin/Actions/DeleteUnit.php` solo hace `$unit->delete()`
sin comprobar `is_default`.

## Qué hacer (MEDIUM)

### 1. Bloquear delete de la Unit default

En `DeleteUnit::handle`:

- Si `$unit->is_default` → `ValidationException` con mensaje i18n
  (p. ej. `unidad_default_no_borrable`) en es/en/ca.
- Si no es default → soft-delete como ahora (transacción).
- Espejo de `DeleteAccount`; no inventes otro mecanismo (Policy abort,
  etc.) salvo que el patrón Unit ya lo use en destroy — hoy es Action.

### 2. UX destroy (mínimo)

En `Units/Index.tsx` (Acciones Delete): el toast/`onError` ya muestra
errores de destroy. Asegura que el mensaje i18n llega al usuario (mismo
patrón que Accounts si aplica). No hace falta deshabilitar el botón
Delete en la fila default (Account tampoco lo oculta; rechaza al
confirmar) — **aceptable** deshabilitar/ocultar Delete en la fila
default si queda más claro; no es obligatorio.

### 3. LOW opcional (mismo PR)

- Toggle status de la Unit default a Inactive: design ya acepta el
  riesgo («admin elige otra Active»). **Account permite** toggle en la
  default. No bloquees el toggle salvo que descubras un contrato
  escrito que lo exija. Si quieres un mínimo: al inactivar la default,
  no reasignar automáticamente (fuera de alcance) — solo documentar en
  comentario de 1 línea o dejar igual.

### 4. Docs (mínimo)

En `docs/modules/Admin.md` fila Unidades: añadir que **delete de la
default está bloqueado** (como en Cuentas).

### 5. Tests

En `tests/Feature/Admin/UnitTest.php` (o extensión):

- No permite borrar la Unit `is_default` → session errors / validation
  (espejo Account).
- Sí permite borrar una Unit no-default (soft delete).
- Mantener: set-default OK ≤1; Inactive/vacío 422; 403 sin update;
  table `is_default`; source CTA/Star.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/UnitTest.php tests/Unit/SetDefaultUnitTest.php
```

Pint dirty PHP. PHPStan en tocados.

## Fuera de alcance

- Checkbox default en Create/Edit de unidad.
- Product tab / `ProductSaleUnit` / pivote.
- Reasignación automática al inactivar o borrar.
- Archive / reabrir design.
- E2E 40.

## Gate de salida

- [ ] `DeleteUnit` rechaza borrar la default (ValidationException + i18n
      es/en/ca).
- [ ] Feature: no-delete default + delete no-default OK.
- [ ] Admin.md menciona delete default bloqueado.
- [ ] Suite filtrada verde; Pint/PHPStan OK.
- [ ] Volver a **25-architecture-review** (re-auditoría del MEDIUM).
