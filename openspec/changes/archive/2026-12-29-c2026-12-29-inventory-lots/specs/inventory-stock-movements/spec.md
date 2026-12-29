# Spec Delta

## MODIFIED Requirements

### Requirement: Almacenes del artículo
Con el artículo cargado, el sistema SHALL listar
los almacenes Active de la company con el saldo de
ese artículo en cada uno, incluido 0. El saldo
SHALL ser la suma de los `result` vigentes de los
lotes de ese producto en ese almacén. El
formulario SHALL aparecer al elegir un almacén
mediante el CTA o al pinchar la fila. El
formulario SHALL NOT pedir lote en este corte.

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

#### Scenario: Almacén a cero visible
- **WHEN** el artículo no tiene movimientos en un
  almacén Active
- **THEN** ese almacén se lista con saldo 0
