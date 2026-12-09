# Proposal

## Why

Tras el vínculo comercial, la ficha de Cliente/Proveedor solo tiene tab
General. Hace falta ver (y, si la contraparte está tutelada por la sesión,
gestionar de forma mínima) las personas de contacto vinculadas a esa
empresa, sin abrir el circuito completo de Usuarios empresa ni conceder
acceso ERP.

## What Changes

- Tab **Usuarios** en Edit Cliente y Edit Proveedor (ServerTable nested).
- Columnas: nombre+apellidos, cargo, email, teléfonos (todos en celda).
- Acción **Enviar notificaciones** stub (sin envío real).
- Si contraparte **tutelada por sesión**: CTA Nuevo usuario (modal), Editar
  (modal), Eliminar = detach `user_companies`; alta **sin roles/permisos ERP**.
- Si contraparte con cuenta propia: solo listado + Notificar.
- Authz: `customers.update` / `providers.update` (llave A); R-TEN-10
  declarado para lectura/gestión anclada al vínculo CP.
- Docs Admin.md; tests de perímetro y tutela.

## Capabilities

### New Capabilities

- `commercial-link-users`: tab Usuarios del vínculo comercial (listado,
  stub notificar, gestión mínima si tutelada).

### Modified Capabilities

- `customer-pricing-defaults`: Edit cliente pasa de “solo General” a
  General + Usuarios.
- `providers`: Edit proveedor simétrico con tab Usuarios.
- `company-tutelage`: tutora puede vincular contactos a la tutelada sin
  provisionar acceso ERP.

## Impact

- Rutas nested bajo `/admin/companies/customers|{providers}/{cp}/users*`
  (R-URL-01).
- Actions dedicadas (no reutilizar tal cual `CreateOrLinkCompanyUser`:
  exige CurrentCompany + rol).
- UI: `Customers/Edit`, `Providers/Edit`, componente compartido de tab.
- Permisos: sin Functionality nueva; gate update del circuito.
- E2E: N/A (no flujo `e2e.md` §4).
