import type { PageProps as InertiaPageProps } from '@inertiajs/core';
import type { SharedData } from './index';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, SharedData {}
}
