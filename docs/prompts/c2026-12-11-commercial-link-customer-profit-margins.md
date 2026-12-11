<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-11-commercial-link-customer-profit-margins
Rule: 10-architecture
Summary: Primer slice de asignación de márgenes de beneficio: N
  márgenes del maestro `profit_margins` por CustomerProvider (vínculo
  **cliente**) con uno por defecto; radio en tab General
  (Ninguno / Tarifa / Margen) que persiste el modo y muestra u oculta
  los tabs Tarifas y Márgenes; quitar `margin_rate` libre del CP.
  Solo Edit cliente (N/A proveedores). CC×margen = change posterior.
Goals:
- Tabla de asignación (nombre explore:
  **`customer_provider_profit_margins`** / modelo
  `CustomerProviderProfitMargin` — 10 valida): `customer_provider_id`,
  `profit_margin_id`, `is_default` (≤1 true por CP), Auditable,
  timestamps, softDeletes; unique CP+margen; **sin** copiar
  `margin_rate` al pivote (vive solo en maestro `profit_margins`).
- N + default; márgenes asignables = Active del tenant vendedor
  (`company_id` = `provider_id` del CP / sesión).
- Quitar columna/uso libre de `margin_rate` en `customer_providers`
  (espejo de lo hecho con `discount_rates`).
- **Tab General (solo Edit cliente):** radio con texto explicativo —
  **Ninguno** | **Tarifa** (descuento) | **Margen de beneficio** —
  que persiste `pricing_mode` (`none` | `discount` | `margin`).
  - `none` → precios PVP; **no** se muestra tab Tarifas ni tab
    Márgenes.
  - `discount` → visible solo tab **Tarifas**; oculto Márgenes.
  - `margin` → visible solo tab **Márgenes**; oculto Tarifas.
- Tab **Márgenes** en Edit cliente: gestionar pool (alta, default,
  desvincular) con patrón UI del ERP (iconos Star/Trash2 +
  ConfirmDialog; no textos tipo «Quitar» en acciones de fila).
- Resolve modo `margin`: % desde margen default del pool; sin
  default → PVP en esa rama. Modo `discount` sigue por tarifas;
  `none` → PVP.
- Sync razonable con pools (10 fija detalle): p. ej. primera
  asignación de margen si mode era `none` → `margin`; vaciar pool
  de márgenes si mode era `margin` → `none`; al cambiar radio no
  hace falta borrar el pool oculto (se conserva).
- UI **solo** Edit cliente. SHALL NOT en Edit proveedor.
NonGoals:
- Asignación de márgenes a centros de coste (CC×provider) — change
  posterior (espejo `worksite_provider_tariffs`).
- Override en pedido/presupuesto (F5).
- UI o pools en Mis proveedores / Edit proveedor (ellos nos aplican
  precios; no al revés).
- Cambiar el maestro Catalog `ProfitMargin` más allá de consumirlo.
- Reabrir N vs 0..1 (cerrado: N + default).
Skills:
- openspec-propose
- tenancy-rbac
- (CustomerProvider / ProfitMargin / resolve / commercial-link — 10)
Notes:
- Origen: `/opsx-explore` tras tarifas CP/CC; Luis: N+default; radio
  General; `none` = PVP sin tabs; primero CP (cliente); N/A
  proveedores.
- `pricing_mode` ya existe; el radio es la UI + visibilidad de tabs.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Pool de márgenes por CustomerProvider
El sistema SHALL permitir asociar N márgenes del maestro
`profit_margins` a un vínculo cliente (`CustomerProvider`, sesión =
vendedor), con como máximo uno `is_default`, vía tabla dedicada sin
duplicar `margin_rate`. Soft delete y auditoría según patrón del
dominio.

#### Scenario: Asignar varios y default
- **WHEN** un actor autorizado en Edit cliente (modo margen) asocia
  dos márgenes y marca uno como default
- **THEN** existen dos filas del CP y exactamente una con
  `is_default` true

#### Scenario: % solo en maestro
- **WHEN** se consulta una asignación
- **THEN** el % proviene de `profit_margins.margin_rate`, no del
  pivote ni de `margin_rate` libre en el CP

### Requirement: Radio de modalidad en General y tabs condicionados
El Edit cliente SHALL exponer en tab General un radio con ayuda:
Ninguno / Tarifa / Margen, persistido como modalidad de pricing.
SHALL mostrar u ocultar tabs Tarifas y Márgenes según el valor.
Ninguno SHALL implicar PVP y ningún tab de tarifas ni márgenes.

#### Scenario: Ninguno
- **WHEN** el modo es `none`
- **THEN** no se muestran tabs Tarifas ni Márgenes y la ficha de
  precio de venta usa PVP (sin pool)

#### Scenario: Tarifa
- **WHEN** el modo es `discount`
- **THEN** se muestra tab Tarifas y se oculta tab Márgenes

#### Scenario: Margen
- **WHEN** el modo es `margin`
- **THEN** se muestra tab Márgenes y se oculta tab Tarifas

### Requirement: UI solo Edit cliente
La gestión del pool de márgenes y el radio de modalidad SHALL
existir solo en Edit cliente. SHALL NOT aparecer en Edit proveedor.

#### Scenario: Ausente en proveedor
- **WHEN** un actor abre Edit proveedor
- **THEN** no ve radio de facturación tarifa/margen ni tab Márgenes
  de este capability

### Requirement: Sin margin_rate libre en CustomerProvider
El sistema SHALL NOT persistir un % de margen suelto en
`customer_providers` como fuente de pricing; en modo `margin` el %
SHALL proceder del maestro vía la asignación default.

#### Scenario: Sin rate libre
- **WHEN** se revisa el modelo tras el change
- **THEN** no hay escritura de `margin_rate` libre en el CP
  independiente del maestro ProfitMargin


## MODIFIED Requirements

<!-- 10: customer-pricing-defaults (margin_rate / resolve / UI);
     commercial-link tabs; Catalog.md backlog asignación. -->
