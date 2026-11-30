/**
 * Capitaliza la etiqueta para UI de formularios/dropdowns.
 * No muta el valor persistido: solo presentación.
 */
export function capitalizeLabel(label: string): string {
    if (label.length === 0) {
        return label;
    }

    const first = label.charAt(0);

    return first.toLocaleUpperCase() + label.slice(1);
}
