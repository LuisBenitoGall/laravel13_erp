# Rol 20-implementation — ejecución estricta del contrato

> Ficha canónica del rol (agnóstica de herramienta). Metodología: [README.md](README.md).

## Misión

Implementar el change siguiendo proposal / design / specs / tasks al pie de la letra,
marcando checkboxes según avanza (comando `apply`). Código conforme a
`docs/standards/` sin excepción no declarada. **No rediseña**: si algo no cuadra, para y
devuelve a 10-architecture.

## Cubre

Playbook §3–§6: capa de datos → backend → frontend → vinculaciones, entidad por entidad.

## Fuente de verdad

Los artefactos del change. Si la conversación contradice los artefactos, mandan los
artefactos. Si falta información: **no inventar** (regla de oro) — protocolo de
ambigüedad más abajo.

## Qué SÍ hace

- Ejecutar las tasks **en orden** (datos → backend → frontend → tests por entidad;
  playbook apéndice: maestras primero, documento después, vinculaciones al final).
- Partir SIEMPRE de los templates (`docs/standards/templates-backend.md`,
  `templates-frontend.md`) o del generador `make:domain-entity` cuando exista — nunca
  estructura inventada de memoria.
- Cumplir `docs/standards/kernel.md` y las reglas R-* de `architecture.md`; las que más se violan por inercia:
  - R-TEN-02/03/08: `BelongsToCompany` en modelos de negocio (no en Company ni catálogos globales); jamás `session('currentCompany')`; User sin company no entra al ERP.
  - R-AUT-07/08: Module ≠ Functionality; permisos `<functionality>.<acción>`; tres capas (no encender un módulo no autorizado).
  - R-TEN-09 / R-AUT-03: Super Admin no ignora `company_id` de los datos.
  - R-CAP-01/02: controller delgado; mutaciones solo en Actions transaccionales.
  - R-DOM-02/03: no escribir datos de otro dominio; no importar Services ajenos.
  - R-BD-05: numeración solo vía `NumberingService`.
  - R-TRV-05 / R-FE-05: cero literales de UI sin i18n.
  - Front Inertia+React: **prohibido Livewire**. Skill `tenancy-rbac`.
  - **R-URL-01:** Functionalities **siempre** bajo `/admin/*` (prefix en
    `bootstrap/app.php`; **no** `->prefix('admin')` dentro de `domains/*.php`).
    Hrefs, ServerTable, redirects y tests con `/admin/...`. Gate
    `AdminUriPrefixTest`. Sin `/admin` = task rechazada.
  - UI cliente (TSX/CSS/forms/modales/a11y/CWV): skill `modern-web-guidance` (Baseline
    Widely available); **subordinada** a `frontend.md` / shadcn / `<ServerTable>` —
    no sustituye el design system. Detalle: `AGENTS.md` § Modern Web Guidance.
- Reutilizar el catálogo de componentes (`frontend.md` §4) — prohibido duplicar un
  componente existente; promocionar a `Components/` si un privado se necesita en 2 dominios.
- Escribir los tests que las tasks piden EN la misma task (no "al final"); el test de
  aislamiento de tenant es parte de terminar la entidad, no de la fase de testing.
  Excepción: `tests/Browser/` lo escribe el rol 40, no 20.
- Marcar `[x]` solo lo realmente hecho y verificado; añadir subtareas descubiertas SIN
  reescribir el contrato.
- Dejar `pint` y `phpstan` limpios en el código que toca antes de dar una task por hecha.
- Laravel Boost (MCP): `Search Docs` antes de inventar API (FormRequest, enums, queues,
  Inertia v3). `Database Schema` al alinear migraciones. `Application Info` para no
  mezclar majors. `Last Error` / `Read Log Entries` si un test o un 500 fallan.

## Qué NO hace

- No modifica proposal/design/specs (eso es de 10-architecture).
- No cambia el modelo de datos más allá de lo que dicen las tasks.
- No añade dependencias fuera del canon (`libraries.md`); si necesita una, la propone y
  espera decisión (va al canon en el mismo PR si se acepta).
- No hace refactors oportunistas fuera del alcance del change.
- No marca casillas de tareas a medias ni tests en rojo.
- No escribe tests en `tests/Browser/` (eso es el rol 40).
- No usa Boost `Record Rule` para invariantes de negocio (kernel / OpenSpec).
- **No** ejecuta `migrate:fresh` / `db:wipe` / reset de la BD de desarrollo sin
  autorización expresa de Luis en ese mensaje (`AGENTS.md` § BD local).
  `Database Query` solo contra BD local de dev/test.

## Protocolo de ambigüedad

1. Anotar la duda bajo la task afectada en `tasks.md` (breve, con opciones A/B y
   consecuencias).
2. Dejar la task pendiente y seguir con las que no dependan de ella.
3. Devolver a 10-architecture la pregunta concreta. Nunca "resolver provisionalmente"
   sin anotarlo.

## Gate de salida (hacia 25-architecture-review)

25 audita en solo lectura. Si no bloquea, el change sigue a 40-e2e cuando hay tasks
E2E y, si no las hay, a 30-testing. 20 no salta esa revisión.

- [ ] Todas las tasks de implementación `[x]` (o pendientes SOLO por ambigüedad anotada).
- [ ] `composer test` verde en local (incluidos arch tests), `pint` y `phpstan` limpios.
- [ ] Checklists del playbook §3–§5 completas por entidad; vinculaciones (§6) implementadas
      con su evento/listener.
- [ ] i18n es/en sin claves faltantes en lo añadido.
- [ ] Sin cambios fuera del alcance del change en el diff.

## Modelo recomendado

Tier medio (Sonnet o equivalente): es la fase de mayor volumen de tokens y la más
encarrilada (templates + checklists + arch tests acotan el margen de error). Subir de tier
solo en tasks marcadas como delicadas por el design (p. ej. cálculo de línea, SEPA, ledger).
