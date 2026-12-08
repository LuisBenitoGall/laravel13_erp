# Design

## Context

Catálogo global geo ya operativo (CRUD modal + toggle + delete fila;
jerarquía countries → provinces → towns). Ver proposal.md — Why.

Delete unitario: `DeleteCountry` bloquea si hay provincias o vatTypes;
`DeleteProvince` si hay towns; `DeleteTown` soft-deletea sin gate de
hijos. Policies Province/Town delegan en `countries.*`.

E2E §4: **N/A**.

## Goals / Non-Goals

**Goals:**

- Mass UI + bulk endpoints + opción A (todo o nada) en las tres tablas.
- Tests de status masivo, delete OK, delete bloqueado sin parciales.

**Non-Goals:**

- Cambiar reglas unitarias de borrado, columnas Index, seeders.
- Cascade delete; mass en otros catálogos.

## Decisions

### D1 — Rutas bulk bajo settings (R-URL-01)

```
POST admin/settings/countries/bulk-status
POST admin/settings/countries/bulk-delete
POST admin/settings/countries/{country}/provinces/bulk-status
POST admin/settings/countries/{country}/provinces/bulk-delete
POST admin/settings/provinces/{province}/towns/bulk-status
POST admin/settings/provinces/{province}/towns/bulk-delete
```

(Named `admin.countries.bulk-status`, etc.; nested names alineados al
resource actual.) Body: `{ ids: number[], status?: 'active'|'inactive' }`.
Redirect `back()` + flash success/error (patrón Products).

Provincias/towns: validar que los `ids` pertenecen al padre de la URL
(404/422 si no).

### D2 — Authz `countries.*` únicamente

Brief mencionó `provinces.*`/`towns.*`; el contrato vigente es
**solo** `countries.update` (bulk-status) y `countries.delete`
(bulk-delete), vía Policies existentes. Sin permisos nuevos (V-07/V-08
no).

### D3 — Bulk status

Action por entidad (o una genérica tipada): cargar ids, authorize
update cada uno (o `viewAny`+gate delete pattern Products),
`update status` en transacción. Sin comprobar hijos.

### D4 — Bulk delete opción A (todo o nada)

1. Resolver modelos de los `ids` (ignorando ya soft-deleted / missing
   → 422 o tratar como no encontrados; preferir **fail si falta id**
   para no silenciar selección stale).
2. **Preflight**: para cada uno, las mismas comprobaciones que
   `DeleteCountry` / `DeleteProvince` (exists provinces/vatTypes /
   towns). Si alguno bloquea → `ValidationException` **antes** de
   borrar ninguno; mensaje reutilizable o agregado claro.
3. Si todos OK → transacción: invocar `Delete*` unitario por id (o
   softDeletes en lote tras preflight).

Towns: preflight trivial; delete unitario basta.

Alternativa descartada: mejor esfuerzo (opción B explore).

### D5 — Frontend

En `Countries/Index`, `Provinces/Index`, `Towns/Index`: prop
`massActions` como Products (`activar` / `desactivar` /
`eliminar`+confirm). `router.post` a bulk endpoints; `onSuccess`
refresh `tableKey`; `onError` toast del mensaje de validación.

Sin columna Estado (requisito vigente del capability).

### D6 — Vinculaciones

| Id | Respuesta |
|---|---|
| V-07 / V-08 | No |
| V-20 | N/A (no entidad nueva) |
| Resto | No |

Excepciones a standards: **ninguna**.

## Risks / Trade-offs

- [Flash/toast de error masivo poco legible] → reutilizar claves
  `pais_con_provincias` / etc. o una clave
  `eliminacion_masiva_bloqueada` con conteo; 20 elige la más clara
  sin inventar UX nueva.
- [Ids de otra rama en nested bulk] → D1 scope al padre.

## Migration Plan

N/A (sin esquema). Deploy = código + tests.

## Open Questions

Ninguna.
