import { config } from '@fortawesome/fontawesome-svg-core';
import { createInertiaApp } from '@inertiajs/vue3';
import { createI18n } from 'vue-i18n';

import en from './i18n/en.json';

config.autoAddCss = false;

const appName = import.meta.env.VITE_APP_NAME || 'Parceler';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    messages: { en },
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        app.use(i18n);
    },
});
