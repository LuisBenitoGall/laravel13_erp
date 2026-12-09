# Tasks — c2026-12-09-commercial-link-user-contacts

## 1. Backend nested contacts

- [x] 1.1 Rutas R-URL-01 bajo
      `customers|{providers}/{cp}/users/{user}` show (emails+phones
      estructurados) y nested `emails*` / `phones*` (store, destroy;
      phones update/destroy/mark-primary); assert pivote contraparte —
      verificar `route:list --path=users`
- [x] 1.2 Authz D3: circuito `.update` + contraparte tutelada por
      sesión + User en pivote; reutilizar Actions UserEmail/Phone —
      verificar tests 1.3–1.4
- [x] 1.3 Feature: tutora show/store/destroy email y phone OK; email
      distinto del principal / unicidad
- [x] 1.4 Feature: no tutora / cuenta propia 403 en mutaciones
      emails/phones nested; User sin pivote al CP ⇒ 404/403

## 2. Frontend edit modal

- [x] 2.1 `CommercialLinkUserDialog` rama edit: fetch show, identidad
      + email RO + `ContactsEmailsPanel` con URLs nested; modal ancho/
      scroll; create sin panel — verificar edit vs create
- [x] 2.2 Tras mutar contactos, refrescar datos del panel (y table key
      si hace falta para columna phones) — verificar UI tras alta
- [x] 2.3 i18n solo si faltan claves del panel en contexto comercial —
      verificar es

## 3. Docs y cierre

- [x] 3.1 Admin.md: edit comercial con contactos; company-users no
      aplica a tutelada; E2E N/A; V-07/V-08 no
- [x] 3.2 Pint dirty + tests del change en verde; sin migrate:fresh

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.

## Correcciones 25 (LOW) — post-apply

- [x] Pest tutora: PUT phones.update + POST phones.mark-primary (happy path)
- [x] Dialog: toast `error_carga` si falla fetch show (sin catch silencioso)
- [x] Smoke providers: show + store email vía `admin.providers.users.*`
