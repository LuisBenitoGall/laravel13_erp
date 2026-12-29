# Spec Delta

## MODIFIED Requirements

### Requirement: Columnas del histórico
El histórico SHALL mostrar fecha, almacén, tipo,
cantidad, saldo y celda. SHALL NOT mostrar
`created_by`. SHALL NOT mostrar el lote en este
corte. La cantidad SHALL llevar signo:
negativa en salidas. El saldo SHALL ser el
`result` de esa línea: saldo de ese lote en su
almacén. Si el
almacén no tiene mapa, la celda SHALL quedar
vacía.

#### Scenario: Salida con signo
- **WHEN** el histórico incluye una línea de
  salida
- **THEN** la cantidad se muestra en negativo

#### Scenario: Saldo de la línea
- **WHEN** una línea dejó ese lote en ese
  almacén en −2
- **THEN** la columna saldo muestra −2

#### Scenario: Sin mapa sin celda
- **WHEN** una línea es de un almacén sin mapa
- **THEN** la columna celda queda vacía
