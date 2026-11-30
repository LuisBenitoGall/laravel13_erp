<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-29-record-summary-title-underline
Rule: 10-architecture
Summary: En vistas de edición, subrayar la parte variable del título
  (p. ej. el nombre del producto) para dar contraste; aplicar a todas las
  fichas Edit existentes y al patrón futuro, incluido Roles / CompanyRoles.
Goals:
- **Parte variable del título subrayada** en vistas de edición (ejemplo:
  «Edición del producto» sin subrayar + «Acero corrugado B500S Ø12»
  subrayado).
- Aplicar a **todas** las vistas de edición similares ya hechas y a las
  futuras vía el patrón canónico (`RecordSummary` + i18n), no página a
  página salvo excepciones.
- **Incluir Roles y CompanyRoles** (hoy no usan `RecordSummary` / título
  con nombre): 10 decide cómo (p. ej. adoptar summary con
  `titleParams.name` o equivalente) para que también muestren el nombre
  subrayado en edición.
- Documentar en `frontend.md` / catálogo `RecordSummary` el contrato
  (futuras Edits heredan el subrayado).
NonGoals:
- Cambiar breadcrumb de AppLayout salvo lo que 10 necesite para Roles.
- Cambiar tipografía/peso del título más allá del subrayado de la parte
  variable.
- Rediseñar tabs, forms o RecordEditLayout en sí.
Skills:
- openspec-propose
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore`; Luis confirma subrayado de la parte variable
  en todas las Edits similares **e incluye Roles**.
- Estado: ~13 Edits usan `RecordSummary` con `t(titleKey, titleParams)`
  en un solo `<h2>` (claves `edicion_*`, `empresa_editar`,
  `delegacion_editar`). Roles/CompanyRoles van por `RoleForm` /
  `CompanyRoleForm` con breadcrumb `rol_editar` /
  `rol_empresa_editar` sin `{{name}}` en h2 de ficha.
- Punto técnico natural: `RecordSummary` (+ ajuste i18n `Trans` /
  marcas); detalle lo cierra 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Nombre variable subrayado en título de Edit
En las vistas de edición que muestran un título con prefijo fijo y parte
variable (nombre u identificador de la entidad), el sistema SHALL
renderizar la parte variable subrayada y el prefijo sin subrayar.

#### Scenario: Producto
- **WHEN** un actor abre la edición de un producto llamado
  «Acero corrugado B500S Ø12»
- **THEN** el título muestra el prefijo de edición sin subrayar y el
  nombre del producto subrayado

#### Scenario: Otras fichas con RecordSummary
- **WHEN** un actor abre cualquier Edit existente que use RecordSummary
  con nombre en el título
- **THEN** la parte variable del título aparece subrayada

### Requirement: Roles y CompanyRoles con el mismo contraste
Las vistas de edición de Roles (plataforma) y CompanyRoles SHALL mostrar
también el nombre del rol como parte variable subrayada del título de
edición (adoptando el patrón canónico o el equivalente que fije 10).

#### Scenario: Edit rol
- **WHEN** un actor abre la edición de un rol
- **THEN** ve un título de edición donde el nombre del rol va subrayado

#### Scenario: Edit rol de empresa
- **WHEN** un actor abre la edición de un rol de empresa
- **THEN** ve un título de edición donde el nombre del rol va subrayado


## MODIFIED Requirements

### Requirement: Contrato RecordSummary / frontend.md
La documentación del componente RecordSummary (y norma de Create/Edit)
SHALL indicar que la parte variable del título de edición va subrayada,
para que las futuras fichas Edit lo hereden sin reimplementar.

#### Scenario: Docs alineadas
- **WHEN** se consulte frontend.md / catálogo tras el change
- **THEN** describe el subrayado de la parte variable del título en Edit
