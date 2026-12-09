import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';
import type { DefineComponent } from 'vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { route as ziggyRoute, ZiggyVue, type Config as ZiggyConfig } from 'ziggy-js';

const appName = import.meta.env.VITE_APP_NAME || 'Zeus Comandos';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => (title ? `${title} | ${appName}` : appName),
        resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
        setup({ App, props, plugin }) {
            const ziggy = page.props.ziggy as unknown as ZiggyConfig & { location: string };
            const ziggyConfig = { ...ziggy, location: new URL(ziggy.location) };

            // `route()` disponível no servidor (sem `window`).
            (globalThis as any).route = (name: any, params?: any, absolute?: boolean) => ziggyRoute(name, params, absolute, ziggyConfig);

            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(createPinia())
                .use(ZiggyVue, ziggyConfig);
        },
    }),
);
