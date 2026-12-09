# Proposal

## Why

El modal de edición de contactos en el tab Usuarios de Cliente/Proveedor
solo permite nombre, apellidos, email principal y cargo. Los Users ya
soportan emails adicionales y N teléfonos en la ficha Users/Edit; la
tutora necesita gestionarlos desde la ficha comercial sin usar rutas
`company-users` (el contacto no es de CurrentCompany).

## What Changes

- Modal **edit** comercial: identidad (email principal RO) +
  `ContactsEmailsPanel` (emails + teléfonos).
- Create del tab **sin cambio**.
- Nested
  `/admin/companies/customers|{providers}/{cp}/users/{user}/emails*` y
  `.../phones*` con authz tutora (mismo perímetro que gestión del tab).
- Payload de edit con emails/phones estructurados (show ligero).
- Reutilizar Actions de UserEmail / Phone.
- Docs + tests. Sin tocar Users/Edit ni profile.

## Capabilities

### New Capabilities

- `commercial-link-user-contacts`: contactos (emails/teléfonos) en el
  modal edit del tab Usuarios CP.

### Modified Capabilities

- `commercial-link-users`: el modal Editar incluye gestión de contactos.
- `user-emails`: authz admite circuito comercial tutora (además de self
  / company-users).
- `user-phones`: idem.
- `company-tutelage`: tutora gestiona emails/teléfonos de contactos de
  la tutelada vía ficha CP.

## Impact

- `CommercialLinkUserDialog` (solo rama edit) + URLs nested.
- Controllers/policies perímetro tutora + pivote contraparte.
- E2E: N/A.
