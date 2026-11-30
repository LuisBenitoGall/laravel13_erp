# Proposal

## Why

En las fichas Edit el título mezcla prefijo fijo y nombre de la entidad
en un solo peso visual; hace falta subrayar la parte variable para
contraste, de forma canónica (todas las Edits actuales y futuras) e
incluyendo Roles / CompanyRoles.

## What Changes

- `RecordSummary`: parte variable del título (`name` / param acordado)
  subrayada; prefijo sin subrayar.
- Ajuste i18n de claves `edicion_*` / equivalentes (es/en/ca).
- Roles plataforma y CompanyRoles: título de edición con nombre
  subrayado (adoptar `RecordSummary` o equivalente).
- `frontend.md` / catálogo: contrato para futuras Edits.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `shell-record-summary`: subrayado de la parte variable del título.
- `platform-roles`: Edit con título canónico (nombre subrayado).
- `company-custom-roles`: Edit empresa con el mismo contraste.

## Impact

- FE: `RecordSummary`, i18n, `RoleForm` / `CompanyRoleForm`.
- Docs: `frontend.md`. Sin BE/deps. E2E §4: **N/A**.
