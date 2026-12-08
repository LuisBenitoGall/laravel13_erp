Usa el agente @.cursor/agents/agent-20-implementation.md guiado por
docs/agents/20-implementation.md.

Change: c2026-12-08-worksite-locations
Origen: informe 25-architecture-review (**APPROVED WITH OBSERVATIONS**).
Corrección **LOW** (docs Admin.md). No reabran diseño.
Contrato: `openspec/changes/c2026-12-08-worksite-locations/`
Si este prompt y los artefactos chocan, mandan los artefactos.
No reescribas proposal.md, design.md ni specs.
No archives. E2E N/A.
**Prohibido** `migrate:fresh` / wipe de BD local.

## Contexto

CRUD `WorksiteLocation` OK: tabla hija, tab Direcciones, ServerTable +
mass, modal geo, CTAs Edit, authz `worksites.*`, geo D4, suite
`WorksiteLocationTest` + `WorksiteTest` 23/23.

Queda una observación LOW del 25 (solo docs):

1. En `docs/modules/Admin.md` § **No entra** sigue figurando
   «engorde de obra (dirección/contactos/geo)» como fuera de alcance,
   pero las **direcciones N** ya están (`WorksiteLocation` /
   `c2026-12-08-worksite-locations`). Contactos / geo-portal / otros
   engordes sí siguen fuera.

## Qué hacer (LOW)

### 1. Actualizar «No entra» en `Admin.md`

Archivo: `docs/modules/Admin.md`, bloque **No entra** (≈ línea con
«engorde de obra…»).

Sustituir la mención a dirección como pendiente, p. ej.:

- «engorde de obra (dirección/contactos/geo)» → algo equivalente a
  «engorde adicional del CC (contactos, portal; **no** las direcciones
  N ya cubiertas por `WorksiteLocation`)»  
  **o** «engorde de obra (contactos/geo/portal)» si preferís ser
  breves.

Mantener el resto del párrafo (SaaS, tarifa-por-CC, F5, etc.).
No reescribir la fila de entidad `WorksiteLocation` (ya está bien).

Opcional: si en el mismo fichero u otro doc de módulo queda un bullet
de backlog que diga «direcciones del CC = próximo change» o el stub
«próximamente», eliminarlo o marcarlo hecho.

## Verificación

```text
php artisan test --compact tests/Feature/Admin/WorksiteLocationTest.php tests/Feature/Admin/WorksiteTest.php
```

Sin cambios PHP esperados → Pint/PHPStan solo si tocáis PHP.

## Fuera de alcance

- Address polimórfica, consumo de `featured` en pedidos/facturación.
- Auto-promover principal tras bulk delete.
- Nuevas rutas geo / Functionality / menú.
- Reabrir design / archive / E2E 40.
- `migrate:fresh` u otros resets de BD local.

## Gate de salida

- [x] `Admin.md` «No entra» ya no presenta las direcciones N del CC
      como fuera de alcance.
- [x] Suite Worksite + WorksiteLocation verde; sin tocar OpenSpec ni
      archive.

Tras esto: nueva sesión **25-architecture-review** (re-auditoría
rápida) → 30-testing.
