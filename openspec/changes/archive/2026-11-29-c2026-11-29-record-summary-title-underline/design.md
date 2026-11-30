# Design

## Context

Ver proposal.md — Why. Hoy `RecordSummary` hace
`t(titleKey, titleParams)` en un `<h2>` único. ~13 Edits pasan
`titleParams={{ name }}`. Roles/CompanyRoles no montan summary: solo
breadcrumb genérico + nombre en input readonly.

## Goals / Non-Goals

**Goals:** subrayado de la variable en título Edit; Roles incluidos;
docs.

**Non-Goals:** restyle tipográfico amplio; rediseñar matriz de permisos;
forzar breadcrumb con nombre.

## Decisions

### D1 — Highlight en `RecordSummary` vía i18n `Trans`

- Claves con marca:  
  `"edicion_producto": "Edición del producto <name>{{name}}</name>"`
  (mismo en en/ca y resto de claves con `{{name}}` usadas en summary).
- Render: `Trans` de react-i18next con  
  `components={{ name: <span className="underline" /> }}`  
  (u `underline underline-offset-2` si hace falta legibilidad).
- Si no hay `titleParams.name` (o param vacío): título plano sin
  forzar marca (compat Contents/badge-only edge).
- **Alternativa rechazada:** subrayar todo el `h2` — contradice el brief.

### D2 — Param canónico = `name`

- Convención documentada: la variable subrayada es `name` en
  `titleParams`. Futuras Edits usan esa clave.
- No hace falta API `titleHighlightParam` en v1.

### D3 — Roles / CompanyRoles adoptan `RecordSummary`

- Al inicio del cuerpo Edit (`RoleForm` / `CompanyRoleForm`), montar
  `RecordSummary` con:
  - `titleKey`: p. ej. `edicion_rol` / `edicion_rol_empresa`
    («Edición del rol `<name>…</name>`»).
  - `titleParams={{ name: role.name }}`.
  - `fields`: mínimo útil (p. ej. universal sí/no en plataforma; o
    array vacío si el componente lo permite — si `fields` es required
    no vacío, un campo muted tipo nombre RO ya visible abajo no
    duplicar; preferir 0–2 fields de contexto sin rediseñar el form).
- No migrar toda la página a `RecordEditLayout` en este change.
- **Alternativa rechazada:** solo subrayar en breadcrumb — no es el h2
  de ficha del ejemplo.

### D4 — Docs

- Actualizar fila `RecordSummary` en `frontend.md` § catálogo + nota en
  Create/Edit: título Edit con `{{name}}` marcado `<name>` y subrayado
  automático.

## Risks / Trade-offs

- [Claves i18n sin actualizar] texto muestra tags literales → Mitigation:
  checklist de todas las claves `edicion_*` / `empresa_editar` /
  `delegacion_editar` + nuevas de rol en es/en/ca.
- [Trans + HTML escaping] → Mitigation: usar `components` de Trans, no
  `dangerouslySetInnerHTML`.

## Migration Plan

1. RecordSummary + i18n existentes.
2. Roles forms + claves nuevas.
3. Docs; smoke visual opcional.

Rollback: revert componente + strings.

## Open Questions

Ninguna bloqueante.
