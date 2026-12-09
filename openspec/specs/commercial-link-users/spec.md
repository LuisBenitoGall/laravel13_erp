## Purpose

Tab Usuarios en la ficha del vínculo comercial (Cliente/Proveedor):
listar contactos de la Company contraparte; gestionarlos solo si está
tutelada por la sesión, sin conceder acceso ERP.

## Requirements

### Requirement: Tab Usuarios en Edit Cliente y Proveedor
El sistema SHALL exponer un tab Usuarios en el Edit de Cliente y de
Proveedor con ServerTable de usuarios vinculados (`user_companies`) a la
Company contraparte del vínculo, columnas nombre+apellidos, cargo
(`position`), email y teléfonos (todos los del User en la celda,
separados). Authz de lectura: `customers.update` o `providers.update`
según el circuito. URIs nested SHALL cumplir R-URL-01 bajo `/admin`.

#### Scenario: Listado por contraparte
- **WHEN** un actor con update del circuito abre el tab Usuarios de un
  vínculo CP
- **THEN** ve solo usuarios con pivote a la Company contraparte de ese
  vínculo

#### Scenario: Notificar stub
- **WHEN** el actor ve una fila del listado
- **THEN** existe acción Enviar notificaciones sin envío real en este
  change

### Requirement: Gestión solo si tutelada por la sesión
Si la contraparte está tutelada por la company de sesión, el sistema
SHALL ofrecer CTA Nuevo usuario (modal), Editar (modal) y Eliminar =
detach del pivote. Si no está tutelada, SHALL NOT ofrecer esa gestión
desde este tab. Alta/link SHALL NOT asignar roles ni permisos Spatie de
ERP.

#### Scenario: Alta sin permisos ERP
- **WHEN** la tutora crea o vincula un usuario desde el modal
- **THEN** el User queda vinculado a la tutelada sin roles ni permisos
  Spatie de ERP

#### Scenario: Eliminar es detach
- **WHEN** la tutora confirma Eliminar
- **THEN** se elimina el `user_companies` con la tutelada y el User
  permanece

#### Scenario: Cuenta propia sin gestión
- **WHEN** la contraparte no está tutelada
- **THEN** el tab muestra listado y Notificar, sin CTA de alta ni
  Editar/Eliminar de gestión

### Requirement: Modal edit con contactos
El modal Editar del tab Usuarios SHALL incluir, además de nombre,
apellidos, cargo y email principal de solo lectura, la gestión de
emails adicionales y teléfonos según `commercial-link-user-contacts`.
El modal Nuevo usuario SHALL permanecer limitado a identidad mínima.

#### Scenario: Edit ampliado
- **WHEN** la tutora edita un contacto
- **THEN** el modal permite identidad y contactos (emails/teléfonos)

#### Scenario: Nuevo sin panel contactos
- **WHEN** la tutora abre Nuevo usuario
- **THEN** no aparece el panel de emails adicionales ni teléfonos

#### Scenario: 403 gestión sin tutela o sin ser tutor
- **WHEN** se intenta store/update/detach y la contraparte no está
  tutelada por la sesión
- **THEN** la mutación responde 403
