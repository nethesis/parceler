import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import NewPasswordForm from '@/components/auth/NewPasswordForm.vue';

const submit = page.getByRole('button', { name: 'Change password' });

function renderForm(props = {}) {
    return render(NewPasswordForm, {
        props: {
            title: 'Change password',
            askCurrentPassword: true,
            errors: {},
            processing: false,
            currentPassword: 'old-password',
            password: 'New-passw0rd',
            confirmation: 'New-passw0rd',
            ...props,
        },
    });
}

describe('NewPasswordForm', () => {
    it('submits a valid password', async () => {
        const screen = await renderForm();

        await submit.click();

        expect(screen.emitted('submit')).toHaveLength(1);
    });

    it('asks for the current password only when told to', async () => {
        const screen = await renderForm({ currentPassword: '' });
        await submit.click();
        await expect
            .element(page.getByText('Enter your current password'))
            .toBeVisible();
        expect(screen.emitted('submit')).toBeUndefined();

        await screen.rerender({ askCurrentPassword: false });
        await expect
            .element(page.getByLabelText('Current password'))
            .not.toBeInTheDocument();
        await submit.click();
        expect(screen.emitted('submit')).toHaveLength(1);
    });

    it.each([
        ['Sh0rt-1'],
        ['no-upperc4se'],
        ['NO-LOWERC4SE'],
        ['No-number'],
        ['N0symbols'],
    ])('refuses the weak password %s', async (password) => {
        const screen = await renderForm({ password, confirmation: password });

        await submit.click();

        await expect
            .element(
                page.getByText('Choose a password that meets all requirements'),
            )
            .toBeVisible();
        expect(screen.emitted('submit')).toBeUndefined();
    });

    it('refuses a confirmation that differs', async () => {
        const screen = await renderForm({ confirmation: 'Other-passw0rd' });

        await submit.click();

        await expect
            .element(page.getByText('Passwords do not match'))
            .toBeVisible();
        expect(screen.emitted('submit')).toBeUndefined();
    });

    it('shows what the server refused and focuses it once saving ends', async () => {
        const screen = await renderForm({ processing: true });

        await screen.rerender({
            processing: false,
            errors: {
                current_password: 'The password is incorrect.',
                token: 'This link has expired',
            },
        });

        await expect
            .element(page.getByText('This link has expired'))
            .toBeVisible();
        await expect
            .element(page.getByText('The password is incorrect.'))
            .toBeVisible();
        await expect
            .element(page.getByLabelText('Current password'))
            .toHaveFocus();
    });
});
