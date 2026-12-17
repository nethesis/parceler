import { config } from '@fortawesome/fontawesome-svg-core';
import { createInertiaApp } from '@inertiajs/vue3';

import { createAppI18n } from './i18n';

config.autoAddCss = false;

const appName = import.meta.env.VITE_APP_NAME || 'Parceler';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        app.use(createAppI18n());
    },
});
