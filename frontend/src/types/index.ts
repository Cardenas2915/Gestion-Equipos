// ── Componentes de UI 

/** Opción de un <select>: lo que se guarda (value) y lo que se ve (label). */
export interface SelectOption {
  value: string | number
  label: string
}

/** Columna de BaseTable. "key" es el campo del objeto que se muestra. */
export interface TableColumn {
  key: string
  label: string
  class?: string 
}