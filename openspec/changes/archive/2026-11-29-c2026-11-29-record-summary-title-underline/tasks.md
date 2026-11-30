# Tasks

> Solo FE + docs + i18n. E2E §4: N/A. Sin entidad BD.

## 1. RecordSummary + i18n

- [x] 1.1 Actualizar `RecordSummary` para renderizar el título con
      `Trans` / marca `<name>` y `className="underline"` (D1). Verificar
      source + que sin `name` no rompe.
- [x] 1.2 Actualizar claves i18n es/en/ca de títulos Edit con `{{name}}`
      usadas por RecordSummary (`edicion_*`, `empresa_editar`,
      `delegacion_editar`, etc.) con `<name>{{name}}</name>`. Verificar
      strings coherentes en los tres locales.

## 2. Roles

- [x] 2.1 Montar `RecordSummary` en Edit plataforma (`RoleForm`) con
      `edicion_rol` + `titleParams.name`. Verificar UI/source.
- [x] 2.2 Montar `RecordSummary` en Edit company (`CompanyRoleForm`) con
      `edicion_rol_empresa` + nombre. Verificar UI/source.
- [x] 2.3 Claves i18n nuevas es/en/ca para esos títulos. Verificar
      ausencia de literales hardcodeados.

## 3. Docs + cierre

- [x] 3.1 Actualizar `docs/standards/frontend.md` (catálogo RecordSummary
      + nota Create/Edit). Verificar texto alineado a specs.
- [x] 3.2 Pint/lint tocados en verde; smoke manual opcional en Products +
      un Rol.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
