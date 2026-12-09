# Design

## Context

Ver proposal.md — Why. Motor existente: `NumberingPattern` +
`NumberingService` + `doc_type=product`. CP es relación bilateral
(`provider_id` / `customer_id`). Brief y explore cierran XOR, fallback
a company id, dos CRUD. UI: códigos en tab General (no tab propio),
solo lado del circuito, reset explícito del emitido.

## Goals / Non-Goals

**Goals:**

- Persistencia y reglas de códigos en CP; emisión propia; UI Edit +
  patrones; menú Empresas.

**Non-Goals:**

- Flag/contable “sufijo = código”; regenerar código emitido; códigos en
  `companies`; sync entre fila directa/inversa; cambiar b2b/b2c (siguen
  no excluyentes; circuito al alta).

## Decisions

### D1 — Columnas y naming

En `customer_providers` (nullable strings + FKs):

| Columna | Dueño nominal |
|---------|----------------|
| `provider_code` | Cliente de la fila (`customer_id`) |
| `provider_numbering_pattern_id` | Emisión del cliente |
| `legacy_provider_code` | Cliente / import / A2 |
| `customer_code` | Proveedor de la fila (`provider_id`) |
| `customer_numbering_pattern_id` | Emisión del proveedor |
| `legacy_customer_code` | Proveedor / import / A2 |

FKs a `numbering_patterns` (`nullOnDelete`). Índice unique compuesto:

- `(customer_id, provider_code)` where provider_code not null
- `(customer_id, legacy_provider_code)` where legacy not null
- `(provider_id, customer_code)` where customer_code not null
- `(provider_id, legacy_customer_code)` where legacy not null  

(MySQL: unique parcial vía índice unique + validación app, o generated
columns; 20 elige el mecanismo idiomatico del proyecto.)

### D2 — XOR y resolución

Por lado: exactamente uno de {code, legacy} o ninguno. Validación
FormRequest + Action. Helper p. ej. `CustomerProvider::effectiveProviderCode(): string`
→ `(string) (provider_code ?? legacy_provider_code ?? provider_id)`;
análogo `effectiveCustomerCode()` con `customer_id`.

### D3 — Quién edita qué (circuitos separados)

| Circuito | Sesión es | Edita en tab General |
|----------|-----------|----------------------|
| Mis clientes | `provider_id` | Solo `customer_*` (patrón XOR legacy) |
| Mis proveedores | `customer_id` | Solo `provider_*` (patrón XOR legacy) |

- Emisión “propia”: solo con patrón Active del `doc_type` de **CurrentCompany**.
- Código emitido (`*_code` + `*_numbering_pattern_id` no null): RO en UI;
  reset con `clear_own_code` (limpia código + FK). Sin regenerar in-place.
- **No A2 / no mitad ajena en el form:** aunque la fila sea ambivalente,
  proveedor y cliente son entornos distintos. El código de la otra mitad
  se gestiona en su ficha. La API del circuito prohíbe campos del lado
  ajeno.
- Sin código manual suelto: `*_code` solo nace de `NumberingService`.

### D4 — Momento de asignación y UX General

Create CP: códigos null. Edit → tab **General** (inicio del card, no tab
«Códigos»):

1. Sin emisión ni legacy → selector de patrón + input legacy (XOR en UI:
   si hay texto en legacy se oculta el patrón; si hay patrón elegido se
   oculta legacy).
2. Tras emitir → input RO del código + icono eliminar (reset).
3. Con legacy → solo input legacy; al vaciar y guardar reaparece el
   patrón.

Al guardar con patrón: `NumberingService::next` + persist code+FK.

### D5 — doc_type y CRUD patrones

`NumberingDocType::Customer = 'customer'`, `::Provider = 'provider'`;
`functionalitySlug()` → `customer-patterns` / `provider-patterns`.

| | Clientes | Proveedores |
|--|----------|-------------|
| Slug Functionality | `customer-patterns` | `provider-patterns` |
| Rutas | `/admin/companies/customer-patterns*` | `/admin/companies/provider-patterns*` |
| Menú Empresas (orden) | tras `customers` | tras `providers` |
| Label ES | Patrones de clientes | Patrones de proveedores |
| Module | `companies` | `companies` |

Espejo UX de product-patterns (ServerTable, Create segmentos inmutables,
Edit meta). Permisos canónicos `*.view|viewAny|create|update|delete`.
Policy NumberingPattern ya parametrizada por doc_type — extender.

Orden Realign companies:  
`… workplaces, worksites, customers, customer-patterns, providers, provider-patterns, company-settings, company-sectors`.

### D6 — Authz códigos en CP

Mutar códigos del vínculo: `customers.update` (lado Mis clientes) /
`providers.update` (lado Mis proveedores), mismo perímetro del CP.
No exigir permisos de patrones para *usar* un patrón Active al emitir
(como producto); sí para CRUD de patrones.

### D7 — Vinculaciones / E2E / docs

- V-07/V-08: sí (dos Functionalities + menú + permisos + Realign + seed
  manager sync según playbook).
- V-04: sí (NumberingService).
- E2E: N/A.
- Glosario: código cliente/proveedor CP, legacy, Functionalities.
- Admin.md + module-map (patrones bajo companies).
- Nota futura contable en Admin.md / design only.

## Risks / Trade-offs

- [Unique parcial MySQL] → Mitigation: validación app + índice unique
  nullable (NULL no colisiona en MySQL unique) o índice compuesto con
  company polo.
- [Reset de emitido] El contador del patrón no retrocede → aceptable;
  el usuario puede elegir otro patrón o legacy tras `clear_own_code`.
- [Fila dual checkbox] Códigos independientes → documentado.

## Migration Plan

1. Migración columnas + enum cases.  
2. Realign + Functionalities + CRUD patrones.  
3. Helper + Update CP codes + UI Edit.  
4. Tests + docs.

## Open Questions

Ninguna bloqueante.
