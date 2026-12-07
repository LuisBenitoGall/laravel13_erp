## 1. Servicio de resolución

- [x] 1.1 Implementar `ResolveStartingSalePrice` (Admin\Support):
      orquestar Lookup F3 + ResolveEffective F2 + PVP; algoritmo D2/D3
      (cascada, margen sobre PVP, round 3). Verificar unit matriz
      básica.
- [x] 1.2 Resultado tipado: `resolved_price`, `currency_id`, `origin`,
      `warning` (`missing_pvp`), `breakdown` proveedor. Verificar
      unit/phpstan shape.
- [x] 1.3 Caso sin PVP → null + warning (sin excepción). Verificar
      unit + clave i18n aviso.
- [x] 1.4 Tests matriz F1–F4: pactado obra/cliente; discount cascada
      (≥2 %); margin; none→PVP; override Worksite; missing_pvp.
      Verificar Pest.

## 2. Frontend / HTTP

- [x] 2.1 N/A — sin UI ni rutas. Verificar que no se añaden Pages/
      domains de motor.

## 3. Docs + suite

- [x] 3.1 `Catalog.md` / `Admin.md` roadmap (F1–F4 hechas; F5
      pendiente; desglose solo proveedor) + tip glosario si aplica.
      Verificar texto.
- [x] 3.2 Suite filtrada helpers pricing F1–F4 verde; Pint dirty;
      PHPStan tocado.

## Workflow follow-up

- `/opsx:apply` → 25-review → 30-testing → `/opsx-archive`.
- Siguiente: Fase 5 pedido/snapshot (cuando exista dominio pedido) y/o
  UI CRUD pactados.
- E2E 40: no aplica.
