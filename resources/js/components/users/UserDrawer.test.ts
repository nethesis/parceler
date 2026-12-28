import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import UserDrawer from '@/components/users/UserDrawer.vue';

const name = page.getByLabelText('Name');
const email = page.getByLabelText('Email');

function renderDrawer(props = {}) {
    return render(UserDrawer, {
        props: {
            isShown: true,
            user: {
                id: 1,
                name: 'Alice',
                email: 'alice@example.com',
                is_current: false,
            },
            errors: {},
            processing: false,
            ...props,
        },
    });
}

describe('UserDrawer', () => {
    it('edits the name and the email', async () => {
        const screen = await renderDrawer();
        await expect.element(name).toHaveValue('Alice');
        await expect.element(email).toHaveValue('alice@example.com');

        await name.fill('Bob');
        await email.fill('bob@example.com');
        await page.getByRole('button', { name: 'Save' }).click();

        expect(screen.emitted('save')).toEqual([
            [{ name: 'Bob', email: 'bob@example.com' }],
        ]);
    });

    it('creates a user', async () => {
        const screen = await renderDrawer({ user: null });
        await expect.element(name).toHaveValue('');
        await expect.element(email).toHaveValue('');

        await name.fill('Bob');
        await email.fill('bob@example.com');
        await page.getByRole('button', { name: 'Create' }).click();

        expect(screen.emitted('save')).toEqual([
            [{ name: 'Bob', email: 'bob@example.com' }],
        ]);
    });

    it('asks for the missing fields, focuses the first one and does not save', async () => {
        const screen = await renderDrawer();
        await name.fill('');
        await email.fill('');

        await page.getByRole('button', { name: 'Save' }).click();

        await expect.element(page.getByText('Enter a name')).toBeVisible();
        await expect.element(page.getByText('Enter an email')).toBeVisible();
        await expect.element(name).toHaveFocus();
        expect(screen.emitted('save')).toBeUndefined();
    });

    it('forgets what was typed when it is opened again', async () => {
        const screen = await renderDrawer();
        await name.fill('Bob');

        await screen.rerender({ isShown: false });
        await screen.rerender({ isShown: true });

        await expect.element(name).toHaveValue('Alice');
    });

    it('shows what the server refused and focuses it once saving ends', async () => {
        const screen = await renderDrawer({ processing: true });
        await expect.element(email).toBeDisabled();

        await screen.rerender({
            processing: false,
            errors: { email: 'This email is already used' },
        });

        await expect
            .element(page.getByText('This email is already used'))
            .toBeVisible();
        await expect.element(email).toHaveFocus();
    });
});
