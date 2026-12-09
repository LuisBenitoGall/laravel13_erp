# Spec Delta — commercial-link-users

## ADDED Requirements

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
