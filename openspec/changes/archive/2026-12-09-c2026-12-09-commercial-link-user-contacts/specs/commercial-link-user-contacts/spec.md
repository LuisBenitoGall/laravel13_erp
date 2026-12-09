# Spec Delta — commercial-link-user-contacts

## Purpose

Gestión de emails adicionales y teléfonos del contacto comercial en el
modal de edición del tab Usuarios de Cliente/Proveedor, reutilizando el
panel de la ficha User y nested bajo el vínculo CP.

## ADDED Requirements

### Requirement: Contactos en edit de usuario comercial
El modal de edición de un usuario del tab Usuarios en Edit Cliente/
Proveedor SHALL permitir gestionar emails adicionales y teléfonos del
User reutilizando `ContactsEmailsPanel`. SHALL exigir el mismo perímetro
de gestión que el tab (contraparte tutelada por la sesión). El email
principal SHALL permanecer no editable. El modal de create SHALL NOT
incluir esa gestión.

#### Scenario: Edit muestra emails y teléfonos
- **WHEN** la tutora abre Editar un contacto del tab Usuarios
- **THEN** ve el bloque de emails adicionales y teléfonos operable

#### Scenario: Create sin contactos extra
- **WHEN** la tutora abre Nuevo usuario
- **THEN** el modal no exige ni muestra gestión de emails adicionales
  ni teléfonos

#### Scenario: Email principal RO
- **WHEN** está en edición
- **THEN** el email principal no se puede cambiar desde el modal

#### Scenario: 403 fuera de tutela
- **WHEN** se intenta mutar emails/phones de un contacto y la
  contraparte no está tutelada por la sesión
- **THEN** responde 403

### Requirement: Nested emails y phones bajo el vínculo CP
El sistema SHALL exponer mutaciones de `user_emails` y `phones` del
contacto bajo URIs nested del vínculo Cliente/Proveedor (R-URL-01), con
assert de pivote a la Company contraparte. SHALL NOT depender de que el
User pertenezca a CurrentCompany.

#### Scenario: Alta email vía nested
- **WHEN** la tutora añade un email adicional desde el modal edit
- **THEN** se persiste el `UserEmail` del contacto de la tutelada

#### Scenario: Alta teléfono vía nested
- **WHEN** la tutora añade un teléfono desde el modal edit
- **THEN** se persiste el phone del contacto de la tutelada
