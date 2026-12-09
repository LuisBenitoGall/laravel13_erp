# Spec Delta — user-emails

## MODIFIED Requirements

### Requirement: Alta de email adicional por modal
El sistema SHALL permitir añadir un email adicional vía modal con email
obligatorio (formato email) y observaciones opcionales. El email SHALL ser
único en `user_emails` y distinto del email principal del user. Authz: self,
`company-users.update` + perímetro de CurrentCompany, **o** tutora del
vínculo comercial según `commercial-link-user-contacts`.

#### Scenario: Alta válida
- **WHEN** un actor autorizado envía email válido no duplicado ni igual al
  principal, con o sin observaciones
- **THEN** se persiste el `UserEmail` y aparece en el listado

#### Scenario: Duplicado o igual al principal
- **WHEN** el email ya existe en `user_emails` o coincide con `users.email`
  del mismo user
- **THEN** la operación se rechaza con error de validación

#### Scenario: Tutora alta vía ficha CP
- **WHEN** la tutora crea un email adicional del contacto desde el modal
  edit comercial
- **THEN** se persiste sin exigir membresía del User en CurrentCompany
