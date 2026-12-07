<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-07-numbering-patterns-products
Rule: 10-architecture
Summary: Patrones de referenciación de productos (fase local) sobre un motor
  transversal NumberingPattern + NumberingService (JSON, R-BD-04/05), con
  Functionality y menú bajo Catálogo. Sin patrones de documentos aún.
Goals:
- Actuar en productos, pensar el diseño **transversal**: una sola entidad de
  patrón por empresa + `doc_type` (p. ej. `product` ahora; budgets/orders/
  invoices más adelante reutilizan el mismo motor sin N tablas gemelas v1).
- Sustituir el modelo v1 (`product_patterns` + `serialize()` + `count()` en
  controlador) por: patrón JSON, contador con bloqueo vía `NumberingService` /
  `document_numbers` (FOR UPDATE), sin calcular números a mano (R-BD-05).
- CRUD de patrones de producto: Functionality nueva bajo Module `products`,
  submenú Catálogo **«Artículos patrones»**, set de permisos canónicos como
  el resto (`product-patterns.*`), rutas bajo `/admin` (R-URL-01).
- En `Product`: trío v1 — `ref` (generada), `manual_ref` (libre) y FK al
  patrón usado. Asignación de `ref` **solo en Edit** cuando aún no hay `ref`
  (elige patrón activo → servicio numera). Una vez asignada, inmutable /
  sin reelegir patrón (como v1).
- Al crear un patrón: obligatorio ≥1 segmento de **dígitos** (numeración tipo
  `00001`); prefijos/sufijos de texto (y year si aplica) son opcionales. Un
  producto puede prescindir de prefijo/sufijo, pero no de la numeración.
- Segmentos del patrón **inmutables** tras el alta (edit = nombre, estado,
  patrón por defecto / meta); preview del ejemplo al componer segmentos.
- Ampliar `NumberingService` (stub actual `DOC-n`) para resolver contra el
  patrón JSON; fase 1 solo consume `doc_type` producto.
NonGoals:
- Patrones de presupuesto, pedido, albarán, factura u otros `*Patterns` v1
  (mismo motor previsto; change aparte).
- Segmento `|serie|` / InvoiceSeries; preferencia de patrón por usuario
  (madurez v1 facturas).
- Asignar `ref` en Create de producto.
- Relación producto↔cliente / referencias cruzadas (hilo siguiente).
- Migración masiva de datos v1 → v2.
- Clonar N tablas `*_patterns` de v1.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- testing-best-practices
- v1-reference
Notes:
- Origen: `/opsx-explore` post cadena precios; v1 en `/admin/product-patterns`
  (~14 modelos `*Patterns`; productos más simples que facturas).
- Opción de modelo acordada: **una tabla** tipo `numbering_patterns`
  (`company_id` + `doc_type` + segments JSON + status + softDeletes +
  `is_default` / meta) — no una tabla por tipo. Nombre exacto de columnas /
  enums lo cierra 10 alineado a glosario (`NumberingPattern`).
- v1 sí valida “sin dígitos” en store de productos; Luis pide dejarlo
  explícito e innegociable en v2 (≥1 bloque digits; ej. `00001`).
- `NumberingService` + `document_numbers` ya existen (kernel tooling); hay que
  ampliarlos (patrón, `pattern_id`, period si aplica). Productos: sin
  `yearly_reset` obligatorio en esta fase (v1 productos no lo usa en create);
  el contrato del servicio puede preverlo para docs futuros — 10 decide
  cuánto del schema genérico nace ya vs mínimo producto.
- Catalog.md hoy marca SKU/código como “No entra”: este change **abre**
  referencia de producto; actualizar ficha/módulo en el apply.
- Contador por patrón (no `count(products)`): soft-delete no reutiliza número.
- Menú: Catálogo → Artículos patrones; slug Functionality acordado en
  explore como `product-patterns`; href tipo `/admin/products/patterns`
  (detalle de ruta lo fija 10 / playbook).
- Glosario: añadir términos de campos Product (`ref` / `manual_ref` / FK)
  si faltan — 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Motor transversal NumberingPattern + NumberingService
El sistema SHALL modelar patrones de numeración por Company con `doc_type`
y segmentos JSON (nunca `serialize`), y SHALL emitir el siguiente valor
solo vía `NumberingService` con bloqueo transaccional (R-BD-04, R-BD-05).
En este change el único `doc_type` consumido es el de producto; el diseño
SHALL permitir reutilizar el mismo motor para otros tipos de documento
sin tablas gemelas por entidad.

#### Scenario: Emisión con bloqueo
- **WHEN** se solicita el siguiente número para un patrón de producto de la
  company en sesión
- **THEN** se obtiene vía `NumberingService` (FOR UPDATE / contador
  persistido), no contando filas de `products` a mano

#### Scenario: Extensibilidad
- **WHEN** en un change futuro se añada otro `doc_type` (presupuesto,
  factura, …)
- **THEN** reutiliza la misma entidad de patrón y el mismo servicio sin
  duplicar el esquema por tipo

### Requirement: CRUD patrones de producto (Functionality + menú)
Bajo Module Optional `products`, SHALL existir la Functionality
`product-patterns` («Artículos patrones») con permisos canónicos Spatie,
CRUD Inertia + ServerTable, y entrada de submenú en Catálogo. Rutas bajo
`/admin` (R-URL-01). Tenancy: solo patrones de la CurrentCompany.

#### Scenario: Menú y permiso de listado
- **WHEN** un usuario con `product-patterns.view` y módulo `products` activo
  autorizado
- **THEN** ve el submenú Catálogo → Artículos patrones y puede listar los
  patrones de su company

#### Scenario: Alta con dígitos obligatorios
- **WHEN** se crea un patrón sin ningún segmento de tipo dígitos
- **THEN** la validación rechaza el alta
- **WHEN** se crea un patrón con al menos un bloque de dígitos (p. ej.
  ancho que produzca `00001`) y cero o más textos/year
- **THEN** el patrón se persiste en JSON

#### Scenario: Segmentos inmutables tras alta
- **WHEN** se edita un patrón existente
- **THEN** se pueden cambiar nombre, estado y meta (p. ej. por defecto),
  pero no redefinir los segmentos del patrón

### Requirement: Referencia de producto (ref / manual_ref / patrón)
`Product` SHALL incorporar `ref` (generada), `manual_ref` (opcional libre)
y FK al patrón usado. La `ref` SHALL asignarse solo en Edit cuando aún
está vacía, eligiendo un patrón activo de la company; la asignación
SHALL usar `NumberingService`. Con `ref` ya asignada, no se reasigna ni
se cambia de patrón.

#### Scenario: Asignación solo en Edit
- **WHEN** un producto sin `ref` se edita eligiendo un patrón activo
- **THEN** se genera y persiste `ref` (y la FK al patrón) vía el servicio

#### Scenario: Create no numera
- **WHEN** se crea un producto nuevo
- **THEN** no se exige ni se asigna `ref` en el alta

#### Scenario: Ref inmutable
- **WHEN** el producto ya tiene `ref`
- **THEN** no se ofrece reelección de patrón ni regeneración de `ref`

#### Scenario: manual_ref independiente
- **WHEN** el usuario informa o cambia `manual_ref`
- **THEN** no altera la `ref` generada ni el contador del patrón

## MODIFIED Requirements

### Requirement: NumberingService deja de ser stub DOC-n para producto
El stub actual de `NumberingService` / `document_numbers` se amplía para
aplicar el patrón JSON del `NumberingPattern` (al menos para productos).
La numeración de producto SHALL NOT quedarse en el formato placeholder
`DOC-{n}` cuando hay patrón.

#### Scenario: Formato según segmentos
- **WHEN** un patrón de producto tiene segmentos texto + dígitos (u solo
  dígitos)
- **THEN** el `formatted` emitido respeta esos segmentos (p. ej. solo
  `00001`, o `ART-00001`)

### Requirement: Catálogo documenta referencia de producto
La ficha / alcance del módulo Catalog deja de tratar el código/referencia
como fuera de alcance: entra `ref` / `manual_ref` / patrones bajo la
Functionality acordada.

#### Scenario: Docs alineadas
- **WHEN** se consulta la documentación de Catalog tras el change
- **THEN** aparecen patrones de artículo y campos de referencia de producto
  como alcance del módulo
