---
description: Gate A — revisa brief y artefactos OpenSpec antes de apply y deja dictamen en docs/audits/<change>-gate-a.md
agent: build
subtask: true
---

Actúa como Test Architecture para el Gate A del change activo: revisor
independiente entre 10 (`/opsx-propose`) y 20 (`/opsx-apply`). Responde en
español.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, usa la única
carpeta de `openspec/changes/` excluyendo `archive/`. Si no hay ninguna o hay
más de una, para y devuelve la lista; no elijas tú. La rama git actual debe
llamarse igual que el change; si no coincide, para y avisa.

Arrancas sin memoria de conversaciones previas: solo cuenta lo que está en
ficheros.

1. Lee `AGENTS.md`, `docs/standards/kernel.md`, `docs/prompts/<change>.md`,
   `openspec/changes/<change>/` (proposal, design, specs, tasks) y la ficha
   `docs/modules/<módulo>.md` del módulo afectado.
2. Ejecuta `openspec validate <change> --strict`.
3. Contrasta los artefactos con el brief (nada perdido ni inventado) y con el
   código real que van a tocar.
4. Revisa: testabilidad de cada scenario y task, tenancy, V-21, R-TEN-05,
   R-URL-01, UI, i18n, MySQL vs SQLite e impacto en tests existentes.
5. Escribe `docs/audits/<change>-gate-a.md`:
   - `Dictamen: OK` o `Dictamen: CORRECCIONES`, fecha y rama;
   - resultado de `openspec validate`;
   - correcciones numeradas, cada una con artefacto, evidencia y qué debe
     cambiar 10;
   - observaciones no bloqueantes, aparte.
   Si el fichero ya existe es una ronda nueva: comprueba primero que lo pedido
   está resuelto, añade `## Ronda N` y actualiza el dictamen de la cabecera.

Ese informe es el único fichero que puedes escribir. No corrijas artefactos, no
toques código ni tests, no hagas commit ni cambies de rama.

Responde con el dictamen, la ruta del informe y el siguiente paso:
`/test-design` si es OK; volver a 10-architecture en Cursor con la ruta del
informe si hay correcciones.
