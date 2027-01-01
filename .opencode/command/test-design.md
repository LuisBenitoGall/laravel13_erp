---
description: Escribe la matriz de tests del change activo (Gate A OK) en docs/tests/<change>.md
agent: build
subtask: true
---

Actúa como Test Architecture en modo Build. Responde en español.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, usa la única
carpeta de `openspec/changes/` excluyendo `archive/`. Si no hay ninguna o hay
más de una, para y devuelve la lista; no elijas tú. La rama git actual debe
llamarse igual que el change; si no coincide, para y avisa.

Arrancas sin memoria de conversaciones previas: solo cuenta lo que está en
ficheros.

1. Comprueba que `docs/audits/<change>-gate-a.md` existe con dictamen OK. Si no,
   para y avisa: falta `/gate-a`.
2. Lee `AGENTS.md`, `docs/tests/_template.md`, `docs/prompts/<change>.md`,
   `openspec/changes/<change>/` (proposal, design, specs, tasks) y la ficha
   `docs/modules/<módulo>.md` del módulo afectado.
3. Escribe/actualiza `docs/tests/<change>.md` con la matriz completa:
   alcance, archivos objetivo, casos por área con IDs y prioridad P0/P1/P2,
   contratos HTTP/JSON/props/errores, permisos/tenant/V-21, validaciones,
   casos límite, i18n, arquitectura, tests existentes a adaptar y
   trazabilidad spec → tests. E2E §4 se declara N/A o aplica según design.
4. No toques `app/`, `database/`, `resources/`, `routes/` ni lances
   `/opsx-apply`. No hagas commit ni cambies de rama.
5. Responde con archivos creados/modificados, número de casos y riesgos
   detectados. Siguiente paso: 20-implementation en Cursor.
