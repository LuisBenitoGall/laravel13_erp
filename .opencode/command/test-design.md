---
description: Escribe la matriz de tests del change activo (Gate A OK) en docs/tests/<change>.md
---

Actúa como Test Architecture en modo Build.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, detecta la
única carpeta activa en `openspec/changes/` excluyendo `archive/`. Si hay más
de una, pregunta cuál antes de continuar.

1. Lee `AGENTS.md`, `docs/tests/_template.md`,
   `docs/prompts/<change>.md`, `openspec/changes/<change>/` (proposal, design,
   specs, tasks) y `docs/modules/Inventory.md` si aplica.
2. Comprueba que existe Gate A OK (o avisa si no consta).
3. Escribe/actualiza `docs/tests/<change>.md` con la matriz completa:
   alcance, archivos objetivo, casos por área con IDs y prioridad P0/P1/P2,
   contratos HTTP/JSON/props/errores, permisos/tenant/V-21, validaciones,
   casos límite, i18n, arquitectura, tests existentes a adaptar y
   trazabilidad spec → tests. E2E §4 se declara N/A o aplica según design.
4. No toques `app/`, `database/`, `resources/`, `routes/` ni lances
   `/opsx-apply`. No hagas commit ni cambies de rama.
5. Responde con archivos creados/modificados, número de casos y riesgos
   detectados.
