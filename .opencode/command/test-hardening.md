---
description: Gate B — ejecuta suite, hace gap-analysis contra la matriz y endurece tests
---

Actúa como Test Architecture para el Gate B (hardening) del change activo.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, detecta la
única carpeta activa en `openspec/changes/` excluyendo `archive/`. Si hay más
de una, pregunta cuál antes de continuar.

1. Lee `AGENTS.md`, `docs/tests/<change>.md` (matriz y registro Gate B),
   `openspec/changes/<change>/` y `docs/standards/testing.md` si existe.
2. Ejecuta la suite relevante (PHP 8.3 de Laragon) y anota comandos y
   resultados; revisa `openspec validate`, Pint y PHPStan si el apply lo exige.
3. Contrasta implementación real contra la matriz y specs:
   - contratos HTTP, códigos, JSON, props Inertia y claves de error;
   - permisos por ruta, V-21, R-TEN-05, tenant y trashed;
   - reglas de dominio D1–D9, i18n, UI/flags, tests existentes adaptados sin
     relajar aserciones;
   - paridad MySQL/CI en lo sensible a collation (LOWER/unique/orden).
4. Añade/ajusta los tests que falten para cubrir P0/P1 de la matriz. No cambies
   reglas de negocio ni amplíes alcance; si un fallo es de implementación,
   devuélvelo con evidencia a 20 (o 25/10 según corresponda).
5. Actualiza en `docs/tests/<change>.md` el registro Gate B (fecha, comandos,
   resultado, huecos, tests añadidos, riesgos). No archives ni hagas commit.
