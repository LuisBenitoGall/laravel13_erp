Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-08-commercial-link-users
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (persistKey ServerTable; polish opcional CTA). No reabran diseño.
Contrato: `openspec/changes/c2026-12-08-commercial-link-users/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

Implementación del change OK: tab Usuarios Cliente/Proveedor, R-TEN-10,
gestión solo si tutelada por sesión, alta sin Spatie, detach, Notificar
stub, suite `CommercialLinkUserTest` 12/12.

Queda una observación LOW del 25 (no bloquea; no inventar alcance):

1. **`persistKey` compartido** — `CommercialLinkUsersPanel` usa
   `persistKey="admin.commercial-link.users"` para **ambos** circuitos
   (clientes y proveedores). Las preferencias de columnas Tabulator
   pueden mezclarse entre Clientes ↔ Proveedores.

Opcional (mismo LOW / polish UX, no obligatorio del gate):

2. El CTA «Nuevo usuario» vive en la ActionBar del Edit y se muestra
   también con el tab General activo. El design/spec no lo prohíben
   (`can.manage_users` + ActionBar). Si el cambio es mínimo, limitar el
   CTA al tab Usuarios mejora claridad; si complica el layout, dejarlo.

## Qué hacer (LOW)

### 1. Separar `persistKey` por circuito (obligatorio)

Archivo: `resources/js/Pages/Admin/Customers/components/CommercialLinkUsersPanel.tsx`

- Añadir prop (p. ej. `persistKey: string` o `circuit: 'customer' | 'provider'`)
  y dejar de hardcodear una sola clave.
- Call sites:
  - `Customers/Edit.tsx` → clave distinta, p. ej.
    `admin.customers.${customer.id}.users` **o**
    `admin.commercial-link.customers.users`
  - `Providers/Edit.tsx` → p. ej.
    `admin.providers.${provider.id}.users` **o**
    `admin.commercial-link.providers.users`
- Preferible incluir el id del vínculo CP (como Modules/Edit hace con
  `module.id`) para no cruzar preferencias entre fichas distintas.
- Sin cambiar endpoint, columnas, authz ni Actions.

### 2. CTA solo en tab Usuarios (opcional)

Si es trivial con el `activeTab` ya existente en Edit Cliente/Proveedor:
mostrar el botón ActionBar «Nuevo usuario» solo cuando
`activeTab === 'users'` (y `can.manage_users`). Si no es trivial, **omitir**
y documentar en una línea del gate que se dejó ActionBar global.

No mover el CTA dentro del panel ServerTable salvo que sea más simple
que condicionar `actions` del `AppLayout`.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/CommercialLinkUserTest.php
```

Sin cambios PHP esperados → Pint/PHPStan solo si tocáis PHP.
tsc/eslint del panel + Edit si el toolchain local lo pide.

## Fuera de alcance

- Notificaciones reales; gestión de no-tuteladas; ficha `Users/Edit`.
- CRUD de teléfonos en el modal; roles/permisos en el alta.
- Cambiar llave A (`customers.update` / `providers.update`) o R-TEN-10.
- Reabrir design / specs / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [x] `persistKey` distinto para circuito clientes vs proveedores (idealmente
      también por id de vínculo CP).
- [x] (Opcional) CTA Nuevo solo con tab Usuarios activo — omitido a propósito:
      ActionBar global (`can.manage_users`) por petición de Luis; no se limita
      al tab Usuarios.
- [x] Suite `CommercialLinkUserTest` verde; OpenSpec sin reescritura; sin
      archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
rápida) → 30-testing.
