import type { route as routeFn } from 'ziggy-js';

declare global {
    // `route()` exposto globalmente pelo @routes (cliente) e pelo ssr.ts (servidor).

    var route: typeof routeFn;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof routeFn;
    }
}
