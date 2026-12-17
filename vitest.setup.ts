import './resources/css/app.css';

import { config as fontAwesomeConfig } from '@fortawesome/fontawesome-svg-core';
import { config } from 'vitest-browser-vue';

import { createAppI18n } from '@/i18n';

fontAwesomeConfig.autoAddCss = false;

config.global.plugins = [createAppI18n()];
