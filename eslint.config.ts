import pluginVitest from '@vitest/eslint-plugin';
import {
    defineConfigWithVueTs,
    vueTsConfigs,
} from '@vue/eslint-config-typescript';
import prettierRecommended from 'eslint-plugin-prettier/recommended';
import simpleImportSort from 'eslint-plugin-simple-import-sort';
import pluginVue from 'eslint-plugin-vue';

// As create-vue's eslint.config.ts, with flat/recommended-error in place of flat/essential.
export default defineConfigWithVueTs(
    {
        name: 'app/files-to-lint',
        files: ['resources/**/*.{vue,ts,mts,tsx}'],
    },

    pluginVue.configs['flat/recommended-error'],
    vueTsConfigs.recommended,

    {
        name: 'app/import-sorting',
        plugins: { 'simple-import-sort': simpleImportSort },
        rules: {
            'simple-import-sort/imports': 'error',
            'simple-import-sort/exports': 'error',
        },
    },

    {
        // Inertia pages are named after their routes, like Dashboard or auth/Login.
        name: 'app/pages',
        files: ['resources/js/pages/**/*.vue'],
        rules: {
            'vue/multi-word-component-names': 'off',
        },
    },

    {
        ...pluginVitest.configs.recommended,
        files: ['resources/**/*.test.ts'],
    },

    // Formats with Prettier through ESLint, and turns off the ESLint rules about layout.
    prettierRecommended,
);
