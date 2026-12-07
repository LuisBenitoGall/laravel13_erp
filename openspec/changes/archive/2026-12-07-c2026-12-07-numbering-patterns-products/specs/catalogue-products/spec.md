# Spec Delta

## ADDED Requirements

### Requirement: Referencia de producto ref y manual_ref
`Product` SHALL persistir `ref` (referencia generada, nullable hasta
asignación), `manual_ref` (referencia libre opcional) y FK al
`NumberingPattern` usado. `ref` SHALL ser única por company entre no
borrados. Create de producto SHALL NOT exigir ni asignar `ref`.

#### Scenario: Create sin ref
- **WHEN** un actor crea un producto con nombre y tipo
- **THEN** el producto queda sin `ref` ni FK de patrón

#### Scenario: manual_ref independiente
- **WHEN** un actor informa o cambia `manual_ref` en Edit
- **THEN** no se altera `ref` ni el contador del patrón

### Requirement: Asignación de ref solo en Edit
Cuando `ref` está vacía, Edit SHALL permitir elegir un patrón Active de
la company con `doc_type=product` y, al guardar, SHALL asignar `ref` y
la FK vía `NumberingService`. Cuando ya hay `ref`, SHALL mostrarla en
lectura y SHALL NOT ofrecer reelección de patrón ni regeneración.

#### Scenario: Asignación en Edit
- **WHEN** un producto sin `ref` se guarda en Edit con un patrón Active
  válido
- **THEN** se persisten `ref` formateada y la FK al patrón

#### Scenario: Ref inmutable
- **WHEN** el producto ya tiene `ref`
- **THEN** el formulario no permite cambiar patrón ni regenerar `ref`

#### Scenario: Patrón inactivo no asignable
- **WHEN** se intenta asignar un patrón Inactive o de otra company
- **THEN** la validación rechaza la asignación
