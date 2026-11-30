<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-30-catalogue-product-units-uom
Rule: 10-architecture
Summary: Evolucionar el tab Unidades del Product al maestro UoM estilo
  ERP: unidad base obligatoria, alternativas adoptadas con coeficiente
  a la base, y preferida/venta; sin MOQ/incremento (change posterior).
Goals:
- Partir del vínculo N:N + preferida ya archivado
  (`catalogue-product-units` / pivote `product_unit`).
- **Unidad base** obligatoria entre las adoptadas (stock / conversión).
- **Coeficientes ahora**: cada alternativa expresa cuántas unidades
  base equivale (p. ej. 1 saco = 25 kg).
- Mantener / alinear **preferida o unidad de venta** con el modelo
  (relación exacta base vs preferida la cierra 10).
- UI en el **mismo tab Unidades**, columna de maestro UoM (la columna
  de cantidades MOQ/incremento queda para el change 3b; placeholder o
  vacío según 10).
- Docs Catalog + specs; tests Pest (base única, coef, sync, tenant).
NonGoals:
- MOQ, incremento, máximo de pedido (change **3b** siguiente).
- Overrides B2B vs B2C en ficha (solo default producto; canales después).
- Máximo de cantidad (descartado en explore).
- Coeficientes stock/venta/compra legacy v1 como tres FKs separadas
  salvo que 10 demuestre que hace falta para el maestro; el debate
  cerró base + alternativas + coef a base.
- Precios/tarifas; Inventory/kardex consumiendo aún el coef.
- CRUD del catálogo Unit Admin.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post tab Unidades; Luis elige formato ERP
  completo en **dos changes**; este brief = **3a** (maestro UoM).
- Decisiones Luis: (1) incluir unidad base; (2) coeficientes ahora;
  (3) solo default producto (no MOQ por canal en ficha); (4) sin
  máximo; (5) dos changes (3a → 3b MOQ+incremento).
- Contexto B2B + B2C tienda a futuro: mismo default de producto;
  no diseñar Portal aquí.
- v1: `unit_id` + `moq` + `commercial_sales_unit` (cantidad, no FK) —
  no clonar la ambigüedad del nombre “unidad comercial” en 3a.
- Visión §2.6: unidades múltiples con coeficientes + MOQ (MOQ = 3b).
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Unidad base obligatoria por producto
Cuando un Product tenga unidades adoptadas, el sistema SHALL designar
exactamente una como unidad base (referencia de conversión/stock).
SHALL NOT permitir cero o más de una base en el conjunto adoptado.

#### Scenario: Marcar base
- **WHEN** un actor autorizado adopta unidades y elige una base entre
  ellas y guarda
- **THEN** queda exactamente una unidad base asociada a ese producto

#### Scenario: Sin base con adoptadas
- **WHEN** hay unidades adoptadas y no hay base válida
- **THEN** la operación se rechaza

### Requirement: Coeficiente a la base
Cada unidad adoptada distinta de la base SHALL tener un coeficiente
que indique cuántas unidades base equivalen a una unidad alternativa
(o el sentido del factor que fije 10 de forma inequívoca). La base
SHALL equivaler a coeficiente 1 (o no requerir factor).

#### Scenario: Alternativa con coef
- **WHEN** el actor guarda saco como alternativa y base kg con factor 25
- **THEN** el sistema persiste que 1 saco equivale a 25 kg (base)

#### Scenario: Coef inválido
- **WHEN** se envía un coeficiente no positivo o ausente donde es
  obligatorio
- **THEN** la operación se rechaza

### Requirement: Tab Unidades columna maestro UoM
El tab Unidades de Edit Product SHALL permitir gestionar adoptadas,
base, coeficientes y preferida/venta de forma clara (columna maestro).
SHALL NOT implementar aún MOQ/incremento (reservado al change 3b).

#### Scenario: Editar maestro UoM
- **WHEN** un actor con `catalogue.update` abre el tab Unidades
- **THEN** puede definir base, alternativas con coef y preferida/venta
  y guardar


## MODIFIED Requirements

### Requirement: Asociación Product Unit (catalogue-product-units)
El contrato de adopción N:N + preferida SHALL ampliarse para incluir
unidad base y coeficientes a base, sin introducir reglas de cantidad
mínima/incremento en este change.

#### Scenario: Preferida y base coexisten
- **WHEN** un producto tiene adoptadas, base y preferida válidas
- **THEN** ambas designaciones quedan persistidas según el modelo que
  cierre 10
