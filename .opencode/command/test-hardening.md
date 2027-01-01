---
description: Gate B — ejecuta suite, hace gap-analysis contra la matriz y endurece tests
agent: build
subtask: true
---

Actúa como Test Architecture para el Gate B (hardening) del change activo.
Responde en español.

Argumento opcional: `$ARGUMENTS` (id del change). Si está vacío, usa la única
carpeta de `openspec/changes/` excluyendo `archive/`. Si no hay ninguna o hay
más de una, para y devuelve la lista; no elijas tú. La rama git actual debe
llamarse igual que el change; si no coincide, para y avisa.

Arrancas sin memoria de conversaciones previas: solo cuenta lo que está en
ficheros.

1. Lee `AGENTS.md`, `docs/tests/<change>.md` (matriz y registro Gate B),
   `openspec/changes/<change>/` y `docs/standards/testing.md` si existe. Si no
   hay matriz, para y avisa: falta `/test-design`.
2. Ejecuta la suite relevante (PHP 8.3 de Laragon) y anota comandos y
   resultados; revisa `openspec validate`, Pint y PHPStan si el apply lo exige.
3. Contrasta implementación real contra la matriz y specs:
   - contratos HTTP, códigos, JSON, props Inertia y claves de error;
   - permisos por ruta, V-21, R-TEN-05, tenant y trashed;
   - decisiones del design (D1–Dn), i18n, UI/flags, tests existentes adaptados
     sin relajar aserciones;
   - paridad MySQL/CI en lo sensible a collation (LOWER/unique/orden).
4. Añade/ajusta los tests que falten para cubrir P0/P1 de la matriz. No cambies
   reglas de negocio ni amplíes alcance; si un fallo es de implementación,
   devuélvelo con evidencia a 20 (o 25/10 según corresponda).
5. Actualiza en `docs/tests/<change>.md` el registro Gate B (fecha, comandos,
   resultado, huecos, tests añadidos, riesgos, devoluciones y dictamen). No
   archives ni hagas commit.
6. Responde con el dictamen y el siguiente paso: 25-architecture-review en
   Cursor si es OK; si no, el rol que debe corregir, con la ruta del registro.
