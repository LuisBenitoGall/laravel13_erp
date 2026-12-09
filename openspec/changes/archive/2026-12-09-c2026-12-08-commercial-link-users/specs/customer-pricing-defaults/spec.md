# Spec Delta — customer-pricing-defaults

## MODIFIED Requirements

### Requirement: Edit cliente con tab General
El Edit de cliente SHALL usar layout con tabs. SHALL incluir el tab
General (sin exigir UI de pricing en ese tab) y el tab Usuarios (véase
capability `commercial-link-users`).

#### Scenario: Post-create
- **WHEN** Create cliente termina OK
- **THEN** el actor ve Edit con tab General

#### Scenario: Tab Usuarios disponible
- **WHEN** el actor abre Edit de un vínculo cliente
- **THEN** puede seleccionar el tab Usuarios
