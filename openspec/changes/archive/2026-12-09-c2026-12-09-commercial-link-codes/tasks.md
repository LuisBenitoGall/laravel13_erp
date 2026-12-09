# Tasks — c2026-12-09-commercial-link-codes

## 1. Datos y motor

- [x] 1.1 Migración `customer_providers`: 6 columnas + FKs a
      `numbering_patterns` (`nullOnDelete`); validación/índices de
      unicidad por polo (D1)
- [x] 1.2 Extender `NumberingDocType` con Customer/Provider +
      `functionalitySlug()`; tests motor emiten por doc_type
- [x] 1.3 Helper resolución `effectiveCustomerCode` /
      `effectiveProviderCode` en modelo o support

## 2. Patrones CRUD (V-07/V-08)

- [x] 2.1 RealignMenuCatalog + AdminCatalogSeeder: Functionalities
      `customer-patterns` / `provider-patterns`; orden menú D5; permisos;
      sync manager Basic según playbook
- [x] 2.2 Policy/rutas/controllers espejo product-patterns bajo
      `/admin/companies/customer-patterns*` y `provider-patterns*`
- [x] 2.3 UI Index/Create/Edit + i18n labels menú
- [x] 2.4 MenuFunctionalityHref + tests menú/403

## 3. Códigos en Edit CP (tab General)

- [x] 3.1 Action(s) update códigos: XOR patrón/legacy, emisión
      NumberingService lado propio, `clear_own_code`, **prohibido** lado
      ajeno y código manual suelto
- [x] 3.2 FormRequests + authz `customers.update` / `providers.update`
- [x] 3.3 UI Edit Cliente/Proveedor: códigos al inicio del tab **General**
      (patrón XOR legacy; emitido RO + trash); **sin** tab «Códigos» ni
      mitad ajena; Create sin códigos
- [x] 3.4 Props patrones Active solo si no hay emisión ni legacy propio

## 4. Docs y registro

- [x] 4.1 Glosario: códigos CP, legacy, Functionalities patrones
- [x] 4.2 Admin.md + module-map; nota futura sufijo cuenta → legacy
- [x] 4.3 E2E N/A

## 5. Tests

- [x] 5.1 XOR y unicidad por polo; resolución fallback company id
- [x] 5.2 Emisión Edit General + reset `clear_own_code`; Create no asigna
- [x] 5.3 Circuito aislado: rechazo de campos del lado ajeno
- [x] 5.4 CRUD patrones aislados por doc_type; R-TEN-05 company
- [x] 5.5 Menú orden customers → customer-patterns → providers →
      provider-patterns (con permisos)

## 6. Cierre

- [x] 6.1 Pint dirty + tests del change en verde
- [x] 6.2 No migrate:fresh / wipe BD local
