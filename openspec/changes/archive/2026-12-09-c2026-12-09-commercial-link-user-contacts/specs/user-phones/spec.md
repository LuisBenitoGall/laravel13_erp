# Spec Delta — user-phones

## MODIFIED Requirements

### Requirement: Alta y edición de teléfono por modal
El sistema SHALL permitir crear y editar vía modal: e164 obligatorio; ext,
tipo (`mobile`|`landline`|`fax`|`other`), etiqueta, notas; toggles WhatsApp
y Primario. Authz: self, `company-users.update` + perímetro de
CurrentCompany, **o** tutora del vínculo comercial según
`commercial-link-user-contacts`.

#### Scenario: Alta válida
- **WHEN** un actor autorizado envía datos válidos no duplicados
- **THEN** se persiste el teléfono y aparece en el listado

#### Scenario: Edición válida
- **WHEN** un actor autorizado guarda cambios de un teléfono existente
- **THEN** el listado refleja los campos actualizados

#### Scenario: Ajeno sin permiso o fuera de perímetro
- **WHEN** un actor no autorizado fuerza store/update/destroy
- **THEN** recibe 403 o rechazo de perímetro

#### Scenario: Tutora alta vía ficha CP
- **WHEN** la tutora crea un teléfono del contacto desde el modal edit
  comercial
- **THEN** se persiste sin exigir membresía del User en CurrentCompany
