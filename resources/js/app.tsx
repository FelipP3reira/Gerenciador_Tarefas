import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Gerenciador de Tarefas';

type ModuloDaPagina = { default: ResolvedComponent };

// A promessa resolve quando a primeira página monta; nada depende disso.
void createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    // resolvePageComponent devolve o módulo inteiro; o Inertia espera o
    // componente. Desembrulhar aqui mantém o tipo honesto nas duas pontas.
    resolve: (name) =>
        resolvePageComponent<ModuloDaPagina>(
            `./Pages/${name}.tsx`,
            import.meta.glob<ModuloDaPagina>('./Pages/**/*.tsx'),
        ).then((modulo) => modulo.default),
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});
