## Purpose

Patrones de numeración por Company y tipo de documento, con segmentos JSON
y emisión concurrente-safe vía NumberingService (cimiento para productos
y, más adelante, documentos).

## Requirements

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

### Requirement: Segmentos JSON con dígitos obligatorios
Los segmentos SHALL ser un array JSON ordenado de objetos con `type` en
`text` | `digits` | `year` (y tipos reservados futuros no expuestos aún).
Un patrón válido MUST incluir al menos un segmento `digits` con ancho
≥1. Prefijos/sufijos de texto y `year` son opcionales. Tras el alta, los
segmentos SHALL ser inmutables.

#### Scenario: Rechazo sin dígitos
- **WHEN** se intenta crear un patrón sin ningún segmento `digits`
- **THEN** la validación rechaza el alta

#### Scenario: Solo dígitos válido
- **WHEN** se crea un patrón con un único segmento `digits` de ancho 5
- **THEN** el patrón se persiste y puede emitir valores tipo `00001`

#### Scenario: Edit no cambia segmentos
- **WHEN** se actualiza un patrón existente
- **THEN** nombre, status y meta (p. ej. default) pueden cambiar, pero
  los segmentos almacenados no

### Requirement: Emisión solo vía NumberingService
El siguiente valor formateado SHALL obtenerse exclusivamente vía
`NumberingService` con bloqueo transaccional sobre el contador del
patrón (R-BD-05). SHALL NOT calcular el siguiente número contando filas
de la entidad de negocio. Soft-delete de entidades numeradas SHALL NOT
reutilizar un número ya emitido.

#### Scenario: Concurrencia sin colisión
- **WHEN** dos procesos solicitan a la vez el siguiente número del mismo
  patrón
- **THEN** reciben secuencias distintas y formateados distintos

#### Scenario: Formato según segmentos
- **WHEN** un patrón tiene texto `ART-` y dígitos de ancho 4
- **THEN** la primera emisión produce un formatted acorde (p. ej.
  `ART-0001`)

### Requirement: Contador por patrón
El contador persistido SHALL estar claveado por company, `doc_type` y
patrón (y period nullable para reinicios futuros). En este change los
patrones de producto SHALL usar period null y sin reinicio anual
obligatorio.

#### Scenario: Contadores independientes por patrón
- **WHEN** la misma company tiene dos patrones de producto activos
- **THEN** cada uno mantiene su propia secuencia
