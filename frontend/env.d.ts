/// <reference types="vite/client" />

// Variables de entorno que usa la app (tipado estricto: si falta o se escribe mal, TypeScript avisa)
interface ImportMetaEnv {
    readonly VITE_API_URL: string
}

interface ImportMeta {
    readonly env: ImportMetaEnv
}