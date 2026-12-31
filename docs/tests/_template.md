# Matriz de tests — <Change>

> Gate A: <Pendiente/OK/Correcciones>. Estado: <pre-apply/en apply/post-apply>.
> Fuentes: brief `docs/prompts/<Change>.md`, `proposal.md`, `design.md`,
> deltas de `specs/`, `tasks.md`.
>
> E2E §4: <N/A | aplica: lista de flujos y tasks 40>.

## Cómo ejecutar

Comandos locales (PHP 8.3 de Laragon) y nota de paridad MySQL/CI si aplica.
No resetear la BD de desarrollo `laravel13_erp`.

## Alcance

Capabilities tocadas, dentro/fuera de alcance (lo que no se debe implementar
ni testear), decisiones D1–Dn relevantes.

## Archivos objetivo

| Tipo | Ruta |
|---|---|
| Feature nuevo/adaptado | `tests/Feature/...` |
| Helpers | `tests/Feature/...Testing.php` |
| Arch | `tests/Architecture/...` |

## Matriz

| ID | Caso / aserción | Archivo | Prio |
|---|---|---|---|
| A01 | ... | ... | P0 |

Convenciones: P0 = bloqueante (seguridad/tenant/contrato core); P1 = regla de
negocio relevante; P2 = borde/observación. Cada fila debe ser verificable con
una aserción concreta (status, JSON, BD, props Inertia, fuente UI si aplica).

## Tests existentes a adaptar

| Test actual | Cambio necesario | Motivo |
|---|---|---|
| ... | ... | ... |

Nunca borrar/relajar aserciones de seguridad, tenancy o V-21.

## Trazabilidad spec → tests

| Capability / requisito | Tests |
|---|---|
| ... | ... |

## Registro Gate B (rellenar tras 20)

- [ ] Suite ejecutada (fecha, comando, resultado)
- [ ] Huecos respecto a matriz
- [ ] Tests añadidos/ajustados
- [ ] Riesgos abiertos / devoluciones a 20/25
