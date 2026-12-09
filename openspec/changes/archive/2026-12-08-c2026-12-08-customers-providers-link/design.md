# Design

## Context

Hoy: CRUD clientes con selector + pricing en Create/Edit; ancla
`BelongsToCompany` → `provider_id`; sin Proveedores; sin tutela.
Ver proposal.md — Why. Inventario explore (huérfana, claim, `*`,
aviso tutor) queda fuera salvo lo imprescindible para Create.

E2E §4: **N/A**.

## Goals / Non-Goals

**Goals:**

- Create XOR + tutelada + dual row opcional + providers + Edit
  General shell.
- Defaults pricing_mode=`none` en backend al crear fila (sin UI Create).

**Non-Goals:**

- Claim verificado, notificaciones, engorde General, CC, R2 ownership.

## Decisions

### D1 — Tutela en `companies`

- Columna `tutored_by_company_id` nullable FK → `companies`
  (`nullOnDelete` o `set null` al borrar tutor — alinear a huérfana
  explore: set null).
- **Tutelada** ⇔ `tutored_by_company_id IS NOT NULL` **y** sin
  `company_accounts` Active de matriz.
- Empresa con cuenta SaaS → `tutored_by_company_id` **debe** ser null
  (invariante; no emancipación completa aquí).
- **SHALL NOT** usar `parent_id` (Delegación).

Alta desde Create comercial: Action **`CreateTutoredCompany`** (o
equivalente) — name, tradename, nif, slug, status Active,
`tutored_by_company_id` = sesión. **Sin** attach users, roles
manager del creador, ni `AssignDefaultCompanyAccount`.

### D2 — `customer_providers`: b2b/b2c + create

- Migración `b2b`/`b2c` boolean not null; default en este circuito
  true/false.
- `pricing_mode` default `none` al insertar (sin pedir en Create).
- Unique `(provider_id, customer_id)` entre no soft-deleted (como hoy).
- Soft delete destroy en ambos circuitos si falta.

### D3 — Ancla tenant vs listado Proveedores

El global scope `provider_id` **sigue** para el modelo (clientes =
sesión vende).

**Mis proveedores:** query **sin** scope (o scope alternativo) +
`where('customer_id', sesión)`. Authorize con Policy que permita
update/delete de esa fila al customer de sesión (nuevo método o gate
`manageAsCustomer`).

Al crear proveedor: fila `provider_id` = contraparte, `customer_id` =
sesión. Si contraparte es **nueva tutelada**, es vendedora en esa fila
pero sin cuenta — válido; ACME gestiona el vínculo como comprador.

Checkbox inverso: tras crear fila principal, crear la otra si no
existe (mismo TX).

### D4 — Create UI (compartida)

Componente reutilizable `CommercialLinkCreateForm` (prop `role`:
`customer` | `provider`):

```
[ Select existente ]  |  [ name, tradename, nif ]
                      |  (bloqueados XOR)
[ ] También como proveedor|cliente
              [Guardar]
```

NIF duplicado al alta: ValidationException + mensaje; UI puede
sugerir “usar existente” (sin claim flow). Enganche emancipación =
link/CTA placeholder opcional si tutelada — **sin** backend claim.

Selector options: companies con NIF, Active|Inactive, excluir sesión;
incluir matrices, delegaciones, tuteladas (explore).

### D5 — Rutas y menú (R-URL-01)

- Clientes (existente): `/admin/companies/customers*`
- Proveedores: `/admin/companies/providers*` (resource Index/Create/
  Edit/table/destroy); Functionality `providers` + `providers.*`
  bajo `empresas`.
- Orden Realign: `… workplaces, worksites, customers, providers,
  company-settings…`
- Post-store: `to_route('admin.customers.edit'|…providers.edit)`.

### D6 — Edit shell

`RecordEditLayout` + summary mínimo (nombre contraparte) + tab
`general` vacío o readout identidad RO (name/tradename/nif) **sin**
form pricing. No-tutor no edita identidad: en este slice, General =
solo lectura de Company + metadatos vínculo; mutación identidad =
backlog.

### D7 — Vinculaciones §6

| Id | Respuesta |
|---|---|
| V-07 | Sí (`providers.*`) |
| V-08 | Sí (menú Proveedores) |
| V-20 | Auditable en CP / Company si toca |
| Resto | No / backlog |

module-map: tutelage + providers bajo Admin.

Excepciones a standards: **ninguna**.

## Risks / Trade-offs

- [Scope BelongsToCompany vs proveedores] → D3 explícito; tests R-TEN
  clientes **y** proveedores.
- [CreateCompany accidental en tutelada] → Action dedicada; test sin
  `company_accounts`.
- [Fila proveedor con provider tutelado] → OK; documentos futuros
  asumen identidad tutelada.

## Migration Plan

1. Migrar `tutored_by_company_id`, `b2b`/`b2c`.
2. Backend link + providers + menu.
3. UI Create/Edit; tests; docs.

Rollback: revert migraciones + código.

## Open Questions

Ninguna bloqueante. Claim/notif/`*` listado = backlog documentado.
