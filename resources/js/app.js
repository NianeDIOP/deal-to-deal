import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { hideSplash, setupPwa } from './pwa';

const appName = import.meta.env.VITE_APP_NAME || 'DEAL TO DEAL';

/**
 * v-stack : sur téléphone, chaque ligne du tableau devient une fiche (voir .is-stacked
 * dans app.css). La directive recopie le titre de colonne sur chaque cellule.
 */
const label = (table) => {
    table.classList.add('is-stacked');
    const titles = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((row) => [...row.cells].forEach((cell, i) => {
        if (cell.colSpan === 1) cell.dataset.label = titles[i] || '';
    }));
};
const stack = { mounted: label, updated: label };

setupPwa();

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .directive('stack', stack)
            .mount(el);
        hideSplash();
    },
    progress: { color: '#FDB913' },
});
