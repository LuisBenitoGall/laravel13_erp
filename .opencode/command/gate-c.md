---
description: Gate C — verifica 25, E2E, DoD y matriz antes de archivar y deja informe en docs/audits/<change>-review.md
agent: build
subtask: true
---

Actúa como Test Architecture para el Gate C del change activo: revisión de
cierre tras 25 (y 40 si aplica) y antes de 30 (`/opsx-archive`). Responde en
español.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, usa la única
carpeta de `openspec/changes/` excluyendo `archive/`. Si no hay ninguna o hay
más de una, para y devuelve la lista; no elijas tú. La rama git actual debe
llamarse igual que el change; si no coincide, para y avisa.

Arrancas sin memoria de conversaciones previas: solo cuenta lo que está en
ficheros.

1. Comprueba que existen las entradas. Si falta alguna, para e indica cuál:
   - `docs/audits/<change>-gate-a.md` con dictamen OK;
   - `docs/tests/<change>.md` con el registro Gate B relleno;
   - `docs/audits/<change>-25.md` con APPROVED o APPROVED WITH OBSERVATIONS.
2. Lee además `AGENTS.md`, `openspec/changes/<change>/` y el DoD de
   `docs/standards/module-playbook.md` §9.
3. Verifica:
   - `tasks.md` completo y con evidencia en el código;
   - casos P0/P1 de la matriz cubiertos por tests reales;
   - E2E: tasks de 40 hechas y en verde, o N/A declarado en design;
   - cada observación de 25: resuelta, aceptada o deuda documentada;
   - DoD punto por punto. El recorrido manual (§9.4) y el archive son de 30:
     déjalos como condición, no como fallo.
4. Vuelve a ejecutar los tests del change (PHP de Laragon),
   `openspec validate <change> --strict`, `pint --test` y PHPStan. Puede haber
   cambios posteriores a Gate B. Separa los fallos propios de los que ya
   existían.
5. Escribe `docs/audits/<change>-review.md`: dictamen (`OK`,
   `OK CON CONDICIONES` o `CORRECCIONES`), fecha, rama, entradas verificadas,
   evidencia de tests, tabla de DoD, disposición de las observaciones de 25 y
   condiciones para 30. Si ya existe es una ronda nueva: añade `## Ronda N` y
   actualiza el dictamen de la cabecera.

Ese informe es el único fichero que puedes escribir. No toques código, tests ni
artefactos, no archives, no hagas commit ni cambies de rama. Nunca resetees la
BD de desarrollo.

Responde con el dictamen, la ruta del informe y el siguiente paso: 30-testing en
Cursor si es OK; si hay correcciones, qué rol (10, 20, 25 o 40) debe atender
cada una.
