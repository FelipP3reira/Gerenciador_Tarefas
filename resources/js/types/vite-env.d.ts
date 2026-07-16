/// <reference types="vite/client" />

// O ImportMetaEnv do Vite tem índice `[key: string]: any`, então toda variável
// própria chega como `any`. Declarar as que a aplicação usa devolve o tipo.
interface ImportMetaEnv {
    // Pode faltar: o Vite troca por `undefined` quando não está no .env.
    readonly VITE_APP_NAME: string | undefined;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}
