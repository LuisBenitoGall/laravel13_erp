# Spec Delta

## ADDED Requirements

### Requirement: Fila de zona abre sus huecos
En el tab Zonas del Edit, la fila de una zona SHALL ofrecer
abrir los huecos de esa zona según `inventory-store-bins`.
SHALL NOT haber tab Huecos del almacén.

#### Scenario: Acción huecos en la fila
- **WHEN** un actor autorizado ve el listado de zonas de un
  almacén con mapa
- **THEN** la fila de la zona permite abrir los huecos de esa
  zona
