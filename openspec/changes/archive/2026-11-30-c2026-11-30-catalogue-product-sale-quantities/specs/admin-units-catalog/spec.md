# Spec Delta

## ADDED Requirements

### Requirement: Flag is_default único en Units
El catálogo `units` SHALL incluir un boolean `is_default`. En todo el
catálogo SHALL haber como máximo una Unit con `is_default=true`. Esa
Unit SHALL servir de UoM de venta global cuando un producto no tiene
preferida. El seeder/migración de datos SHALL dejar marcada como default
la Unit de piezas/unidades del catálogo v1 (slug `unidad`). La UI Admin
para cambiar el flag SHALL NOT formar parte de este change.

#### Scenario: Una sola default
- **WHEN** se marca una Unit como default
- **THEN** cualquier otra pierde `is_default` y solo esa queda true

#### Scenario: Seed unidad
- **WHEN** se aplica la migración/seed de este change sobre datos v1
- **THEN** la Unit slug `unidad` queda con `is_default=true`
