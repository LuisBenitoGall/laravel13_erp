# Tasks — c2026-12-20-worksites-master-sin-pricing-venta

## 1. Datos

- [x] 1.1 Sin migración ni modelo nuevo — verificar diff vacío en
      `database/migrations`

## 2. Backend y autorización

- [x] 2.1 `WorksiteTariffAuthorization::allowsManage`: quitar atajo
      dueño (`can('update', $worksite)`); solo commercial-link —
      verificar unit/feature 403 CC propio
- [x] 2.2 `WorksiteController::edit`: no cargar
      `WorksiteTariffPoolPayload`; no enviar `assigned_tariffs` /
      `tariff_options` / `can.manage_tariffs` — verificar Inertia
- [x] 2.3 Rutas nested tarifas y márgenes intactas; controllers
      siguen usando la misma authz — verificar `route:list`

## 3. Frontend

- [x] 3.1 `Worksites/Edit.tsx`: quitar tab Tarifas e imports del
      pool; tabs General + Direcciones — verificar UI
- [x] 3.2 Borrar `WorksiteTariffsPanel.tsx` si queda sin uso;
      conservar Dialogs/hooks del Edit cliente — verificar grep
- [x] 3.3 Confirmar `Worksites/Edit` sin márgenes (ya ausente)

## 4. Tests

- [x] 4.1 Edit maestro: Inertia sin props de pool; fuente Edit sin
      `WorksiteTariffsPanel` / tab tarifas
- [x] 4.2 HTTP tarifas y márgenes: happy-path sobre CC de tutelada
      (como caso tutor existente); 403 dueño sobre CC propio
- [x] 4.3 Cascada / Actions / commercial-link tutor y no-tutor
      siguen verdes; R-TEN-05 pool ajeno

## 5. Docs y cierre

- [x] 5.1 Admin.md: Edit maestro sin tab Tarifas; authz pool =
      commercial-link; comentarios PHP/rutas alineados
- [x] 5.2 Suite acotada verde + Pint (+ PHPStan si toca); sin
      migrate:fresh / wipe BD local

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Vista proveedores en Mis CC / F3 / F5: fuera.
