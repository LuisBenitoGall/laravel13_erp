# Design

## Context

Ver proposal.md — Why. `ContactsEmailsPanel` ya parametriza store/destroy
URLs de emails y phones. `company-users/.../emails|phones` aborta si el
User no pertenece a CurrentCompany; contactos CP son de la tutelada.

## Goals / Non-Goals

**Goals:**

- Edit modal con panel reutilizado; nested CP; authz tutora; create
  intacto; email principal RO.

**Non-Goals:**

- Contactos en create; cambiar listado ServerTable (salvo no romper
  columna phones string); Users/Edit; profile; roles ERP.

## Decisions

### D1 — UI: un modal edit ampliado

Rama `isEdit` del `CommercialLinkUserDialog`: `max-w-4xl` + scroll;
bloque identidad (name, surname, email RO, position) + debajo
`ContactsEmailsPanel` con `canManage=true` (solo se abre edit si ya hay
gestión). Create: sin panel.

### D2 — Payload: show ligero al editar

`GET .../users/{user}` (o show contacts) nested bajo CP devuelve
`emails[]` y `phones[]` estructurados + identidad/position. Al abrir
edit se hace fetch (Inertia visit parcial o `getJson`); evita hinchar
todas las filas del ServerTable. La columna `phones` del table puede
seguir siendo string concatenado.

### D3 — Authz nested

| Acción | Circuito | Perímetro |
|--------|----------|-----------|
| show contacts / store|destroy emails / store|update|destroy|mark-primary phones | `.update` customers/providers | contraparte `isTutored()` por sesión **y** User con pivote a esa contraparte |

No exigir `company-users.update` ni membresía en CurrentCompany.
Reutilizar Actions Create/Delete UserEmail y equivalentes Phone.
R-TEN-10: mutar contactos de User anclado a Company tutelada vía CP.

### D4 — Rutas R-URL-01

`customers|{providers}/{cp}/users/{user}/emails` (POST, DELETE)
`.../phones` (POST, PUT, DELETE, mark-primary)
más show del user/contacts para el modal.

### D5 — Vinculaciones / E2E

Sin Functionality nueva. E2E N/A. Admin.md: edit comercial + contactos.

## Risks / Trade-offs

- [Modal alto] Panel dos columnas en dialog → Mitigation: scroll;
  max-height.
- [Fetch al editar] Latencia → Mitigation: show mínimo; loading state.
- [Doble Dialog] Panel abre modales hijos → Mitigation: ya funciona en
  Users/Edit; cuidar z-index.

## Migration Plan

Sin migración de esquema. Rutas + UI edit + tests + docs.

## Open Questions

Ninguna bloqueante. Show vs enriquecer table: D2 cierra show.
