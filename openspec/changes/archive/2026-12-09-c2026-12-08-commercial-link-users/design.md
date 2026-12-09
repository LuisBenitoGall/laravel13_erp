# Design

## Context

Ver proposal.md — Why. Edit CP hoy: un tab General RO. Contraparte =
`customer_id` (clientes) o `provider_id` (proveedores). Tutela =
`Company::isTutored()`. `CreateOrLinkCompanyUser` ancla a
`CurrentCompany` y asigna rol — incompatible con alta sin permisos ERP
sobre otra Company.

## Goals / Non-Goals

**Goals:**

- Tab Usuarios simétrico Cliente/Proveedor con listado ServerTable.
- Gestión (alta/editar/detach) solo si tutelada por sesión.
- Contactos sin matriz Spatie de ERP.

**Non-Goals:**

- Notificaciones reales; gestión de no-tuteladas; ficha `Users/Edit`;
  borrar User; roles/permisos en el alta; CRUD de teléfonos en el modal
  (la columna es solo lectura agregada); `company-users.*` como llave.

## Decisions

### D1 — Authz llave A + R-TEN-10 anclado al CP

**Decisión:** Gate con `customers.update` (lado clientes) /
`providers.update` (lado proveedores) sobre el `CustomerProvider` de la
ruta. Listar usuarios de la Company contraparte es proyección
cross-company **declarada R-TEN-10**: solo si el actor puede update ese
vínculo CP y la contraparte es la del row. Mutaciones (store/update/detach)
además exigen `counterpart.isTutored()` y
`tutored_by_company_id === CurrentCompany`.

**Descartado:** exigir `company-users.*` (doble llave).

### D2 — Action dedicada, no CreateOrLinkCompanyUser

**Decisión:** Actions nuevas, p. ej. `CreateOrLinkTutoredCompanyContact`,
`UpdateTutoredCompanyContact`, `DetachTutoredCompanyContact` (nombres
finales a 20). Alta/link:

- Company destino = contraparte tutelada (no CurrentCompany como tenant
  de negocio del contacto).
- **Sin** `assignRole` / sync permisos.
- Email nuevo → User (`password` null, `is_admin` false o true según
  convención mínima sin acceso útil; preferir `is_admin=false`,
  `status=true`, `is_public` default del Create usuarios si aplica).
- Email existente (no soft-deleted) → attach pivote si no vinculado;
  **sin** rol; si ya vinculado a esa company → 422.
- Soft-deleted email → rechazo (mismo espíritu que CompanyUsers).
- Pivote: `position` (cargo); `department` null.

**Descartado:** reutilizar CreateOrLink sin cambios (rompe assert sesión +
rol).

### D3 — Modal campos (MVP cerrado por 10)

**Create:** name (required), surname, email (required), position/cargo.
Sin rol, sin send_credentials, sin teléfonos en el form.

**Edit:** name, surname, position. Email **solo lectura** en edit.

**Teléfonos:** solo columna de tabla (concatenación de todos los `phones`
del User, separador coma/espacio). Sin alta/edición de phones aquí.

### D4 — Rutas nested R-URL-01

```
/admin/companies/customers/{customer}/users/table|  (GET JSON)
/admin/companies/customers/{customer}/users        (POST)
/admin/companies/customers/{customer}/users/{user} (PUT, DELETE)
```

Ídem `providers/{provider}/...`. Binding: `{customer}`/`{provider}` =
`CustomerProvider` scoped al perímetro del circuito. `{user}` debe estar
vinculado a la contraparte.

Notify: sin endpoint (stub UI).

### D5 — UI

Tab `usuarios` en `RecordEditLayout`. ServerTable + `can.manage_users`
(boolean from backend: tutelada && tutor=sesión && update). CTA Nuevo solo
si `can.manage_users`. Row actions: Notificar siempre (no-op/toast);
Edit/Delete solo si manage.

Componente compartido p. ej. `CommercialLinkUsersTab` usado por
Customers/Edit y Providers/Edit.

### D6 — Vinculaciones / E2E

Sin entidad/Functionality nueva (V-07/V-08 no). V-20 N/A o Auditable User
si el update toca User. E2E N/A. Actualizar `docs/modules/Admin.md`.

## Risks / Trade-offs

- [User sin password/roles] Puede existir sin entrar al ERP → Mitigation:
  intencional (contacto); login fallará o sin menú útil.
- [Email ya en otra company] Attach adicional OK (User multi-company);
  sin rol en la tutelada.
- [Lectura RO de no-tutelada] Expone contactos de empresa con cuenta
  propia vía CP → Mitigation: D1 + solo quien tiene update del vínculo.

## Migration Plan

Sin migración de esquema. Orden: Actions/rutas → UI tab → docs/tests.

## Open Questions

Ninguna bloqueante (campos modal cerrados en D3).
