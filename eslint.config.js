import js from '@eslint/js';
import globals from 'globals';

export default [
    {
        ignores: ['public/**', 'vendor/**', 'node_modules/**', 'storage/**'],
    },
    js.configs.recommended,
    {
        files: ['resources/js/**/*.js', 'vite.config.js'],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: {
                ...globals.browser,
                ...globals.node,
            },
        },
        rules: {
            'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            'no-unreachable': 'error',
            'no-duplicate-imports': 'error',
            'no-constant-condition': 'error',
        },
    },
];
