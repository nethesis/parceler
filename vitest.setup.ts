import './resources/css/app.css';

import { config as fontAwesomeConfig } from '@fortawesome/fontawesome-svg-core';
import { config } from 'vitest-browser-vue';

import { createAppI18n } from '@/i18n';

fontAwesomeConfig.autoAddCss = false;

config.global.plugins = [createAppI18n()];

// Fonts load lazily on first use, which would leave screenshots on the fallback font
await Promise.all([
    document.fonts.load('400 1em Poppins'),
    document.fonts.load('500 1em Poppins'),
]);
