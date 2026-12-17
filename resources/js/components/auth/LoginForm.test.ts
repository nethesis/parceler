import { describe, expect, it } from 'vite-plus/test';
import { render } from 'vitest-browser-vue';

import LoginForm from '@/components/auth/LoginForm.vue';

function renderForm(props: { email?: string; errorMessage?: string } = {}) {
    return render(LoginForm, {
        props: { email: '', password: '', processing: false, ...props },
    });
}

describe('LoginForm', () => {
    it('asks for the missing fields, focuses the first one and does not submit', async () => {
        const screen = await renderForm();

        await screen.getByRole('button', { name: 'Sign in' }).click();

        await expect
            .element(screen.getByText('Enter your email'))
            .toBeVisible();
        await expect
            .element(screen.getByText('Enter your password'))
            .toBeVisible();
        await expect.element(screen.getByLabelText('Email')).toHaveFocus();
        expect(screen.emitted('submit')).toBeUndefined();
    });

    it('focuses the password when only that is missing', async () => {
        const screen = await renderForm({ email: 'admin@example.com' });

        await screen.getByRole('button', { name: 'Sign in' }).click();

        await expect
            .element(screen.getByLabelText('Password', { exact: true }))
            .toHaveFocus();
        expect(screen.emitted('submit')).toBeUndefined();
    });

    it('submits once both fields are filled', async () => {
        const screen = await renderForm();

        await screen.getByLabelText('Email').fill('admin@example.com');
        await screen
            .getByLabelText('Password', { exact: true })
            .fill('secret-password');
        await screen.getByRole('button', { name: 'Sign in' }).click();

        expect(screen.emitted('submit')).toHaveLength(1);
    });

    it('matches the screenshot with a server error', async () => {
        const screen = await renderForm({
            errorMessage: 'These credentials do not match our records.',
        });

        await expect.element(screen.container).toMatchScreenshot();
    });
});
