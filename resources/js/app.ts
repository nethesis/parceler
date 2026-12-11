import { config } from '@fortawesome/fontawesome-svg-core';
import { createInertiaApp } from '@inertiajs/vue3';

config.autoAddCss = false;

const appName = import.meta.env.VITE_APP_NAME || 'Parceler';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
});
