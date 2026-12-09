# Tasks — c2026-12-08-commercial-link-users

## 1. Backend

- [x] 1.1 Actions: CreateOrLinkTutoredCompanyContact (sin rol/permisos),
      UpdateTutoredCompanyContact (name/surname/position),
      DetachTutoredCompanyContact; asserts tutela + tutor = sesión
- [x] 1.2 FormRequests + authz `customers.update` / `providers.update` +
      gate manage (tutelada); 403/422 email soft-deleted / ya vinculado
- [x] 1.3 Rutas nested R-URL-01 bajo customers/{cp}/users y
      providers/{cp}/users (table, store, update, destroy); scoped binding
      (nota 20: `{user}` se resuelve contra los pivotes de la contraparte —
      `CommercialLinkCounterpart::findUser` → 404 si no vinculado; no hay
      relación Eloquent CP→users para `scopeBindings()`)
- [x] 1.4 Table JSON: name+surname, position, email, phones concatenados;
      props Edit `can.manage_users`

## 2. Frontend

- [x] 2.1 Tab Usuarios compartido en Customers/Edit y Providers/Edit
      (ServerTable + Notificar stub)
- [x] 2.2 CTA Nuevo + modal create (name, surname, email, cargo) si
      `can.manage_users`
- [x] 2.3 Row actions Edit modal + Delete detach confirm solo si manage
- [x] 2.4 i18n claves del tab/acciones/modales

## 3. Docs

- [x] 3.1 `docs/modules/Admin.md`: tab Usuarios CP + reglas tutela /
      R-TEN-10 / sin permisos ERP
- [x] 3.2 E2E N/A; V-07/V-08 no (sin Functionality nueva)

## 4. Tests

- [x] 4.1 Listado solo contraparte; 403 sin update del circuito
- [x] 4.2 No tutelada: table OK, store/update/destroy 403, sin manage
- [x] 4.3 Tutelada+tutor: create sin roles Spatie; detach no borra User;
      update position/name
- [x] 4.4 Aislamiento: CP de otra sesión no opera (404/403 perímetro)

## 5. Cierre

- [x] 5.1 Pint dirty + tests del change en verde
- [x] 5.2 No migrate:fresh / wipe BD local
