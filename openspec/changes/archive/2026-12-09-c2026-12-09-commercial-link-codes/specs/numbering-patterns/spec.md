# Spec Delta — numbering-patterns

## MODIFIED Requirements

### Requirement: NumberingPattern por company y doc_type
El sistema SHALL persistir patrones de numeración por `company_id` y
`doc_type` (string), con nombre, slug, segmentos JSON, status
Active/Inactive, flag de patrón por defecto, soft deletes y auditoría.
Los valores de `doc_type` admitidos en el contrato del motor SHALL
incluir al menos `product`, `customer` y `provider`. SHALL NOT usar
`serialize()` PHP (R-BD-04). SHALL NOT crear una tabla por tipo de
documento.

#### Scenario: Aislamiento por company
- **WHEN** un actor de la company A lista patrones
- **THEN** solo ve patrones de A

#### Scenario: Un default por company y doc_type
- **WHEN** se marca un patrón como por defecto para un `doc_type`
- **THEN** los demás patrones activos de esa company y `doc_type` dejan
  de ser por defecto

#### Scenario: doc_type customer y provider
- **WHEN** se crea un patrón con `doc_type` customer o provider
- **THEN** el motor lo acepta y emite secuencias independientes del
  doc_type product
