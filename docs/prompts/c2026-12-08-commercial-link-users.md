<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-commercial-link-users
Rule: 10-architecture
Summary: Tab Usuarios en Edit de Cliente y de Proveedor: listar usuarios
  vinculados a la Company contraparte; RO + Notificar stub si tiene cuenta
  propia; si está tutelada por la sesión, CTA alta en modal (sin permisos
  ERP), Editar modal y Eliminar = detach del vínculo.
Goals:
- Añadir tab **Usuarios** en Edit Cliente y Edit Proveedor (simétrico).
- Tabla ServerTable de usuarios vinculados a la **empresa contraparte**
  del vínculo (`customer_id` o `provider_id`), no a la sesión.
- Columnas: nombre + apellidos, cargo (`user_companies.position`), email,
  teléfonos (**todos** en la celda, separados — p. ej. comas).
- Acciones siempre: **Enviar notificaciones** (botón visible; comportamiento
  vacío / stub en este change).
- Si la contraparte **no** está tutelada (tiene cuenta propia / no
  `isTutored()`): vista de listado + Notificar; sin Editar/Eliminar de
  gestión ni CTA de alta (perímetro: no gestionar usuarios de empresa
  ajena con cuenta propia).
- Si la contraparte **está tutelada** y el tutor es la company de sesión
  (matriz tutora): además Editar y Eliminar en acciones, y CTA superior
  **Nuevo usuario** → modal alta + vínculo a la tutelada.
- Alta: se crea el User y se vincula a la tutelada **sin permisos ni roles
  ERP de ningún tipo** (no entra al ERP con matriz de permisos).
- Eliminar: quita la **vinculación** (`user_companies`), no borra el User.
- Editar: **modal** suficiente (no ficha `Users/Edit` completa).
- Authz del circuito: llave **A** — `customers.update` / `providers.update`
  (quien gestiona el vínculo comercial); no exigir `company-users.*` de
  más. Lectura/gestión de usuarios de la contraparte anclada al vínculo CP
  (declarar R-TEN-10 en design si 10 lo requiere).
NonGoals:
- Implementar el envío real de notificaciones (solo stub del botón).
- Gestionar usuarios (alta/editar/detach) de contrapartes **no** tuteladas
  desde este tab.
- Ficha completa `Users/Edit` desde este circuito.
- Borrar el registro User al “eliminar”.
- Asignar roles/permisos Spatie en el alta desde este modal.
Skills:
- openspec-propose
- tenancy-rbac (tutela, perímetro, R-TEN-10)
- (ServerTable nested / modal Create — 10 completa según ficha)
Notes:
- Origen: `/opsx-explore` tras `customers-providers-link` (tab General ya
  existe; siguiente tab Usuarios).
- Contraparte = company del lado cliente o proveedor del `CustomerProvider`.
- Tutela operativa = `Company::isTutored()` (tutor + sin cuenta SaaS Active);
  `CreateTutoredCompany` hoy no crea `user_companies` ni roles — coherente
  con alta sin permisos ERP.
- Cargo = pivote `position`. Teléfonos = morph `phones` del User; UI muestra
  **todos** en una celda (opción B).
- Reutilizar patrones de `CreateOrLinkCompanyUser` / CompanyUsers **solo**
  donde encajen; 10 decide Action dedicada vs extensión (alta sin rol).
- Campos exactos del modal de alta/edición (además de lo implícito
  nombre/apellidos/email/cargo): no se cerró lista campo a campo — 10
  propone mínimo viable alineado a CompanyUsers Create sin rol/credenciales
  forzadas, o pregunta a Luis si hace falta.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Tab Usuarios en Edit Cliente y Proveedor
El sistema SHALL exponer un tab Usuarios en el Edit de Cliente y de
Proveedor que liste, vía ServerTable, los usuarios vinculados a la Company
contraparte del vínculo comercial, con columnas nombre+apellidos, cargo,
email y teléfonos (todos los del usuario en la celda).

#### Scenario: Listado por contraparte
- **WHEN** un actor con permiso de update del circuito abre el tab Usuarios
  de un vínculo CP
- **THEN** ve solo usuarios con vínculo `user_companies` a la Company
  contraparte de ese vínculo

#### Scenario: Notificar stub
- **WHEN** el actor ve una fila del listado
- **THEN** existe acción Enviar notificaciones sin comportamiento de envío
  real en este change

### Requirement: Gestión solo si tutelada por la sesión
Si la contraparte está tutelada por la company de sesión, el sistema SHALL
permitir CTA Nuevo usuario (modal: crear User + vínculo a la tutelada sin
roles/permisos ERP), Editar en modal, y Eliminar = detach del pivote. Si la
contraparte no está tutelada, SHALL NOT ofrecer esa gestión desde este tab.

#### Scenario: Alta sin permisos ERP
- **WHEN** la tutora crea un usuario desde el modal del tab Usuarios
- **THEN** existe User vinculado a la tutelada y sin asignación de roles ni
  permisos Spatie de ERP

#### Scenario: Eliminar es detach
- **WHEN** la tutora confirma Eliminar en una fila
- **THEN** se elimina el vínculo `user_companies` con la tutelada y el User
  permanece

#### Scenario: Cuenta propia sin gestión
- **WHEN** la contraparte no está tutelada (cuenta propia)
- **THEN** el tab muestra el listado y Notificar, sin CTA de alta ni
  Editar/Eliminar de gestión de vínculo


## MODIFIED Requirements

<!-- Ninguno nombrado explícitamente más allá de ampliar Edit Cliente/Proveedor
     (tabs). 10 enlaza capabilities customers/providers / company-tutelage. -->
