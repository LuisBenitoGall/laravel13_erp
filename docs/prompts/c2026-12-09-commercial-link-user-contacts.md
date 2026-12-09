<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-commercial-link-user-contacts
Rule: 10-architecture
Summary: En el modal de edición de usuarios del tab Usuarios de Cliente/
  Proveedor, reutilizar ContactsEmailsPanel para gestionar emails
  adicionales y teléfonos; create y email principal inmutables como hoy.
Goals:
- Adaptar el **formulario de edición** del contacto comercial (modal)
  para incluir emails adicionales y varios teléfonos del User.
- **Reutilizar** `ContactsEmailsPanel` (que ya incluye la columna de
  teléfonos / `ContactsPhonesPanel`) con las mismas reglas UX que en
  Users/Edit (cards, modales de alta, primario de teléfono, etc.).
- Create del tab Usuarios **sin cambio**: sigue siendo nombre,
  apellidos, email principal y cargo.
- Email principal en edit: **sigue solo lectura** / inmutable.
- Identidad editable en el mismo modal: nombre, apellidos, cargo (como
  ahora) + bloque contactos debajo; modal más ancho/scroll si hace
  falta.
- Rutas nested bajo el vínculo CP para emails/phones del User (las
  rutas `company-users/.../emails|phones` no sirven: exigen membresía
  en CurrentCompany; el contacto es de la contraparte tutelada).
  Authz = mismo perímetro que ya gestiona el tab (tutora + update
  circuito); reutilizar Actions existentes de UserEmail / Phone.
- Al abrir edit, disponer de emails y phones estructurados (hoy el
  Resource solo manda phones como string concatenado).
NonGoals:
- Añadir emails/teléfonos en el modal de **create**.
- Cambiar authz del tab Usuarios (sigue solo gestión si tutelada por
  la sesión).
- Cambiar el Index/listado ServerTable más allá de lo necesario para
  alimentar el edit (columnas actuales OK).
- Ficha Users/Edit de sesión ni profile.
- Roles Spatie / credenciales ERP en contactos tutelados.
Skills:
- openspec-propose
- tenancy-rbac (perímetro tutora vs company-users)
- (ContactsEmailsPanel / nested CP — 10 completa)
Notes:
- Origen: `/opsx-explore`. Luis: (1) sólo edit (2) reusar panel
  (3) email principal sigue inmutable.
- Modelo: mismos `user_emails` y phones polimórficos del User.
- Payload edit: show ligero o enriquecer respuesta al abrir modal —
  10 decide.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Contactos en edit de usuario comercial
El modal de edición de un usuario del tab Usuarios en Edit Cliente/
Proveedor SHALL permitir gestionar emails adicionales y teléfonos del
User reutilizando el panel de contactos de la ficha User
(`ContactsEmailsPanel`). SHALL exigir el mismo perímetro de gestión
que el tab (contraparte tutelada por la sesión). El email principal
SHALL permanecer no editable en ese modal.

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


## MODIFIED Requirements

<!-- 10 enlaza commercial-link-users / user-emails / user-phones. -->
